<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;

/**
 * Handles end-of-year promotion decisions and academic-year rollover.
 */
class PromotionService
{
    public function __construct(
        private readonly GradeService $grades,
        private readonly EnrollmentService $enrollment,
    ) {
    }

    /**
     * Decide whether a student passes for the year and, if so, move them into
     * the next class. Returns the outcome.
     *
     * @return array{promoted:bool, reason:?string, overall:float, enrollment:?Enrollment}
     */
    public function promoteStudent(Student $student, AcademicYear $academicYear): array
    {
        $minOverall = (float) config('school.promotion.min_overall_percentage', 40.0);
        $corePass = (float) config('school.promotion.core_subject_pass_percentage', 40.0);

        $subjectIds = Grade::query()
            ->where('student_id', $student->getKey())
            ->where('academic_year_id', $academicYear->getKey())
            ->distinct()
            ->pluck('subject_id');

        $subjects = Subject::query()->whereIn('id', $subjectIds)->get();

        $percentages = [];
        $failedCore = [];

        foreach ($subjects as $subject) {
            $pct = $this->grades->applyCategoryWeights($student, $subject, $academicYear);
            $percentages[] = $pct;

            if (($subject->is_core ?? false) && $pct < $corePass) {
                $failedCore[] = $subject->name ?? ('Subject #' . $subject->getKey());
            }
        }

        $overall = ! empty($percentages) ? round(array_sum($percentages) / count($percentages), 2) : 0.0;

        if (! empty($failedCore)) {
            return [
                'promoted' => false,
                'reason' => 'Failed core subject(s): ' . implode(', ', $failedCore),
                'overall' => $overall,
                'enrollment' => null,
            ];
        }

        if ($overall < $minOverall) {
            return [
                'promoted' => false,
                'reason' => "Overall {$overall}% below required {$minOverall}%.",
                'overall' => $overall,
                'enrollment' => null,
            ];
        }

        $enrollment = $this->reassignSection($student, $academicYear);

        return [
            'promoted' => true,
            'reason' => null,
            'overall' => $overall,
            'enrollment' => $enrollment,
        ];
    }

    /**
     * Move a promoted student into a balanced section of the next class level.
     * If no higher class exists the student is graduated instead.
     */
    public function reassignSection(Student $student, AcademicYear $academicYear): ?Enrollment
    {
        return DB::transaction(function () use ($student, $academicYear) {
            $currentClass = ClassRoom::query()->find($student->class_room_id);
            $currentLevel = (int) ($currentClass->level ?? 0);

            $nextClass = ClassRoom::query()
                ->where('level', '>', $currentLevel)
                ->orderBy('level')
                ->first();

            if (! $nextClass) {
                $student->forceFill(['status' => StudentStatus::Graduated])->save();

                return null;
            }

            $section = $this->enrollment->assignSection($nextClass);

            return $this->enrollment->enrollStudent($student, $section, $academicYear);
        });
    }

    /**
     * Advance all active students from one academic year to the next by running
     * promotion for each. Deactivates the source year and activates the target.
     *
     * @return array{promoted:int, retained:int, graduated:int}
     */
    public function rolloverAcademicYear(AcademicYear $from, AcademicYear $to): array
    {
        $summary = ['promoted' => 0, 'retained' => 0, 'graduated' => 0];

        DB::transaction(function () use ($from, $to, &$summary) {
            $studentIds = Enrollment::query()
                ->where('academic_year_id', $from->getKey())
                ->where('status', 'active')
                ->pluck('student_id')
                ->unique();

            foreach ($studentIds as $studentId) {
                $student = Student::query()->find($studentId);
                if (! $student || $student->status !== StudentStatus::Active) {
                    continue;
                }

                $result = $this->promoteStudent($student, $to);

                if ($result['promoted']) {
                    $summary['promoted']++;
                } elseif ($student->fresh()->status === StudentStatus::Graduated) {
                    $summary['graduated']++;
                } else {
                    $summary['retained']++;
                }
            }

            $from->forceFill(['is_active' => false])->save();
            $to->forceFill(['is_active' => true])->save();
        });

        return $summary;
    }
}
