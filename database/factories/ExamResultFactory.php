<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ExamResult>
 */
class ExamResultFactory extends Factory
{
    protected $model = ExamResult::class;

    public function definition(): array
    {
        $obtained = fake()->numberBetween(30, 100);

        return [
            'exam_id' => Exam::factory(),
            'student_id' => Student::factory(),
            'marks_obtained' => $obtained,
            'grade' => $this->letterFor($obtained),
            'remarks' => fake()->optional(0.3)->sentence(),
            'is_published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => ['is_published' => true]);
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
