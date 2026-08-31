<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Events\StudentEnrolled;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Handles the admission workflow: application -> review -> admission,
 * roll-number generation, capacity-balanced section assignment and enrollment.
 */
class EnrollmentService
{
    /**
     * Register a new admission application. The student starts in a pending
     * (non-active) state until reviewed.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function apply(array $attributes): Student
    {
        return DB::transaction(function () use ($attributes) {
            $student = new Student($attributes);
            $student->status = StudentStatus::Withdrawn; // treated as "applicant" until reviewed
            $student->admission_status = 'applied';
            $student->save();

            return $student;
        });
    }

    /**
     * Move an application forward or reject it during review.
     */
    public function review(Student $student, bool $approved, ?string $notes = null): Student
    {
        $student->admission_status = $approved ? 'approved' : 'rejected';
        $student->admission_notes = $notes;
        $student->save();

        return $student;
    }

    /**
     * Finalise admission for an approved applicant: balance the student into a
     * section of the target class, then enroll for the given academic year.
     */
    public function admit(Student $student, ClassRoom $classRoom, AcademicYear $academicYear): Enrollment
    {
        if (($student->admission_status ?? null) !== 'approved') {
            throw new RuntimeException('Only approved applicants can be admitted.');
        }

        $section = $this->assignSection($classRoom);

        return $this->enrollStudent($student, $section, $academicYear);
    }

    /**
     * Generate the next sequential roll number within a section, formatted as
     * "<section-code>-<0001>". Falls back to the section id when no code exists.
     */
    public function generateRollNumber(Section $section): string
    {
        $code = $section->code ?? ('S' . $section->getKey());

        $last = Enrollment::query()
            ->where('section_id', $section->getKey())
            ->count();

        return sprintf('%s-%04d', $code, $last + 1);
    }

    /**
     * Pick the section of a class with the most free capacity, balancing sizes.
     *
     * @throws RuntimeException when the class has no section with free space.
     */
    public function assignSection(ClassRoom $classRoom): Section
    {
        $sections = $classRoom->sections()
            ->withCount('students')
            ->get();

        if ($sections->isEmpty()) {
            throw new RuntimeException("Class #{$classRoom->getKey()} has no sections configured.");
        }

        $best = $sections
            ->map(function (Section $section) {
                $capacity = (int) ($section->capacity ?? 0);
                $free = $capacity - (int) $section->students_count;

                return ['section' => $section, 'free' => $free];
            })
            ->sortByDesc('free')
            ->first();

        if ($best['free'] <= 0) {
            throw new RuntimeException("All sections of class #{$classRoom->getKey()} are full.");
        }

        return $best['section'];
    }

    /**
     * Enroll a student into a section for an academic year, guarding against
     * duplicate enrollment and section over-capacity, then fire StudentEnrolled.
     */
    public function enrollStudent(Student $student, Section $section, AcademicYear $academicYear): Enrollment
    {
        return DB::transaction(function () use ($student, $section, $academicYear) {
            $section = Section::query()->lockForUpdate()->findOrFail($section->getKey());

            $exists = Enrollment::query()
                ->where('student_id', $student->getKey())
                ->where('academic_year_id', $academicYear->getKey())
                ->exists();

            if ($exists) {
                throw new InvalidArgumentException(
                    "Student #{$student->getKey()} is already enrolled for the {$academicYear->getKey()} year."
                );
            }

            $currentCount = Enrollment::query()
                ->where('section_id', $section->getKey())
                ->where('academic_year_id', $academicYear->getKey())
                ->count();

            if ($section->capacity !== null && $currentCount >= (int) $section->capacity) {
                throw new RuntimeException("Section #{$section->getKey()} is at full capacity.");
            }

            $rollNumber = $this->generateRollNumber($section);

            $enrollment = Enrollment::create([
                'student_id' => $student->getKey(),
                'section_id' => $section->getKey(),
                'class_room_id' => $section->class_room_id,
                'academic_year_id' => $academicYear->getKey(),
                'roll_number' => $rollNumber,
                'status' => 'active',
                'enrolled_at' => now(),
            ]);

            $student->forceFill([
                'section_id' => $section->getKey(),
                'class_room_id' => $section->class_room_id,
                'roll_number' => $rollNumber,
                'status' => StudentStatus::Active,
                'admission_status' => 'admitted',
            ])->save();

            StudentEnrolled::dispatch($student->fresh(), $section, $academicYear);

            return $enrollment;
        });
    }
}
