<?php

namespace Database\Factories;

use App\Enums\ExamStatus;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Exam>
 */
class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        $start = fake()->numberBetween(8, 13);

        return [
            'academic_year_id' => AcademicYear::factory(),
            'subject_id' => Subject::factory(),
            'name' => fake()->randomElement(['Midterm Exam', 'Final Exam', 'Unit Test', 'Term Assessment']),
            'exam_date' => fake()->dateTimeBetween('now', '+2 months')->format('Y-m-d'),
            'start_time' => sprintf('%02d:00', $start),
            'end_time' => sprintf('%02d:00', $start + 2),
            'room' => 'Room '.fake()->numberBetween(101, 320),
            'total_marks' => 100,
            'pass_marks' => 40,
            'status' => ExamStatus::Scheduled,
        ];
    }

    public function status(ExamStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
