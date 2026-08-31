<?php

namespace App\Services;

use App\Events\GradePublished;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeCategory;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records grades and computes derived academic metrics: letter grades, GPA,
 * category-weighted subject scores and class ranks.
 */
class GradeService
{
    /**
     * Persist a grade after validating that achieved marks do not exceed the
     * maximum, then publish it.
     *
     * @param  array<string, mixed>  $attributes  student_id, subject_id, grade_category_id, academic_year_id, marks, max_marks
     */
    public function recordGrade(array $attributes): Grade
    {
        $marks = (float) ($attributes['marks'] ?? $attributes['marks_obtained'] ?? 0);
        $maxMarks = (float) ($attributes['max_marks'] ?? 0);

        if ($maxMarks <= 0) {
            throw new InvalidArgumentException('max_marks must be greater than zero.');
        }
        if ($marks < 0 || $marks > $maxMarks) {
            throw new InvalidArgumentException("Marks ({$marks}) must be between 0 and max_marks ({$maxMarks}).");
        }

        $percentage = round(($marks / $maxMarks) * 100, 2);

        $grade = DB::transaction(function () use ($attributes, $marks, $percentage) {
            $key = array_filter([
                'student_id' => $attributes['student_id'] ?? null,
                'subject_id' => $attributes['subject_id'] ?? null,
                'grade_category_id' => $attributes['grade_category_id'] ?? null,
                'academic_year_id' => $attributes['academic_year_id'] ?? null,
            ], fn ($v) => $v !== null);

            $values = [
                'marks_obtained' => $marks,
                'max_marks' => $attributes['max_marks'],
                'percentage' => $percentage,
                'letter_grade' => $this->mapLetterGrade($percentage),
                'remarks' => $attributes['remarks'] ?? null,
            ];

            return empty($key)
                ? tap(new Grade(array_merge($attributes, $values)))->save()
                : Grade::updateOrCreate($key, $values);
        });

        GradePublished::dispatch($grade);

        return $grade;
    }

    /**
     * Map a percentage to a letter grade using the configurable scale in
     * config/school.php, optionally applying +/- modifiers.
     */
    public function mapLetterGrade(float $percentage): string
    {
        $scale = config('school.grading.scale');
        $plusMinus = (bool) config('school.grading.plus_minus', false);

        foreach ($scale as $band) {
            if ($percentage >= $band['min']) {
                $letter = $band['letter'];

                if ($plusMinus && $letter !== 'F') {
                    $span = 10; // each band spans 10 percentage points
                    $within = $percentage - $band['min'];
                    if ($within >= $span - (10 / 3)) {
                        $letter .= '+';
                    } elseif ($within < (10 / 3)) {
                        $letter .= '-';
                    }
                }

                return $letter;
            }
        }

        return 'F';
    }

    /**
     * Grade points for a percentage, from the configured scale.
     */
    public function gradePoints(float $percentage): float
    {
        foreach (config('school.grading.scale') as $band) {
            if ($percentage >= $band['min']) {
                return (float) $band['points'];
            }
        }

        return 0.0;
    }

    /**
     * Weighted GPA across a student's subjects for an academic year, weighted
     * by each subject's credit_hours. Uses category-weighted subject scores.
     */
    public function calculateGpa(Student $student, AcademicYear $academicYear): float
    {
        $subjectIds = Grade::query()
            ->where('student_id', $student->getKey())
            ->where('academic_year_id', $academicYear->getKey())
            ->distinct()
            ->pluck('subject_id');

        if ($subjectIds->isEmpty()) {
            return 0.0;
        }

        $subjects = Subject::query()->whereIn('id', $subjectIds)->get()->keyBy('id');

        $totalPoints = 0.0;
        $totalCredits = 0.0;

        foreach ($subjectIds as $subjectId) {
            $subject = $subjects->get($subjectId);
            if (! $subject) {
                continue;
            }

            $credits = (float) ($subject->credit_hours ?? 1);
            $percentage = $this->applyCategoryWeights($student, $subject, $academicYear);

            $totalPoints += $this->gradePoints($percentage) * $credits;
            $totalCredits += $credits;
        }

        return $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.0;
    }

    /**
     * Compute a subject's overall percentage for a student by combining each
     * grade category's average with its weight_percentage. If category weights
     * do not sum to 100 they are normalised against the weights actually
     * present so partial data still yields a sensible score.
     */
    public function applyCategoryWeights(Student $student, Subject $subject, AcademicYear $academicYear): float
    {
        $grades = Grade::query()
            ->where('student_id', $student->getKey())
            ->where('subject_id', $subject->getKey())
            ->where('academic_year_id', $academicYear->getKey())
            ->get();

        if ($grades->isEmpty()) {
            return 0.0;
        }

        $categories = GradeCategory::query()
            ->whereIn('id', $grades->pluck('grade_category_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $weightedSum = 0.0;
        $weightTotal = 0.0;

        $byCategory = $grades->groupBy('grade_category_id');

        foreach ($byCategory as $categoryId => $categoryGrades) {
            $avg = round($categoryGrades->avg('percentage'), 2);
            $weight = (float) ($categories->get($categoryId)->weight_percentage ?? 0);

            if ($weight <= 0) {
                continue;
            }

            $weightedSum += $avg * $weight;
            $weightTotal += $weight;
        }

        if ($weightTotal <= 0) {
            // No usable category weights: fall back to a simple average.
            return round($grades->avg('percentage'), 2);
        }

        return round($weightedSum / $weightTotal, 2);
    }

    /**
     * Rank every student in a section for a subject/year by their
     * category-weighted percentage. Ties share the same rank ("1224" style).
     *
     * @return Collection<int, array{student_id:int, percentage:float, rank:int}>
     */
    public function calculateClassRank(Section $section, Subject $subject, AcademicYear $academicYear): Collection
    {
        $studentIds = Grade::query()
            ->whereHas('student', fn ($q) => $q->where('section_id', $section->getKey()))
            ->where('subject_id', $subject->getKey())
            ->where('academic_year_id', $academicYear->getKey())
            ->distinct()
            ->pluck('student_id');

        $scores = $studentIds->map(function ($studentId) use ($subject, $academicYear) {
            $student = Student::query()->find($studentId);

            return [
                'student_id' => (int) $studentId,
                'percentage' => $student
                    ? $this->applyCategoryWeights($student, $subject, $academicYear)
                    : 0.0,
            ];
        })->sortByDesc('percentage')->values();

        $rank = 0;
        $position = 0;
        $previous = null;

        return $scores->map(function (array $row) use (&$rank, &$position, &$previous) {
            $position++;
            if ($previous === null || $row['percentage'] < $previous) {
                $rank = $position;
                $previous = $row['percentage'];
            }
            $row['rank'] = $rank;

            return $row;
        });
    }

    /**
     * Livewire-facing adapter for the GradeEntrySheet component.
     *
     * @param  array<int, array{student_id:int, grade_category_id:int, marks_obtained:float, max_marks:float}>  $rows
     * @return Collection<int, Grade>
     */
    public function saveSheet(int $subjectId, array $rows, int $recordedBy, bool $publish = false): Collection
    {
        $academicYear = AcademicYear::where('is_current', true)->firstOrFail();

        return DB::transaction(function () use ($subjectId, $rows, $academicYear, $publish) {
            return collect($rows)->map(function (array $row) use ($subjectId, $academicYear, $publish) {
                return $this->recordGrade([
                    'student_id' => $row['student_id'],
                    'subject_id' => $subjectId,
                    'grade_category_id' => $row['grade_category_id'],
                    'academic_year_id' => $academicYear->getKey(),
                    'marks_obtained' => $row['marks_obtained'],
                    'max_marks' => $row['max_marks'],
                    'published' => $publish,
                ]);
            });
        });
    }
}
