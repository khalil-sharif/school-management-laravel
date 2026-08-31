<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeCategory;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Grade>
 */
class GradeFactory extends Factory
{
    protected $model = Grade::class;

    public function definition(): array
    {
        $maxMarks = 100;
        $obtained = fake()->numberBetween(35, 100);

        return [
            'student_id' => Student::factory(),
            'subject_id' => Subject::factory(),
            'grade_category_id' => GradeCategory::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'marks_obtained' => $obtained,
            'max_marks' => $maxMarks,
            'letter_grade' => $this->letterFor($obtained / $maxMarks * 100),
            'is_published' => true,
            'recorded_by' => User::factory(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => ['is_published' => false]);
    }

    private function letterFor(float $pct): string
    {
        return match (true) {
            $pct >= 90 => 'A',
            $pct >= 80 => 'B',
            $pct >= 70 => 'C',
            $pct >= 60 => 'D',
            default => 'F',
        };
    }
}
