<?php

namespace Database\Factories;

use App\Enums\FeeStatus;
use App\Models\AcademicYear;
use App\Models\Fee;
use App\Models\FeeType;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Fee>
 */
class FeeFactory extends Factory
{
    protected $model = Fee::class;

    public function definition(): array
    {
        $amount = fake()->randomElement([100, 150, 200, 300, 500]);

        return [
            'student_id' => Student::factory(),
            'fee_type_id' => FeeType::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'amount' => $amount,
            'amount_paid' => 0,
            'due_date' => fake()->dateTimeBetween('-1 month', '+2 months')->format('Y-m-d'),
            'status' => FeeStatus::Pending,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'amount_paid' => $attributes['amount'],
            'status' => FeeStatus::Paid,
        ]);
    }

    public function partial(): static
    {
        return $this->state(fn (array $attributes) => [
            'amount_paid' => round($attributes['amount'] * 0.5, 2),
            'status' => FeeStatus::Partial,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'due_date' => now()->subDays(10)->format('Y-m-d'),
            'status' => FeeStatus::Overdue,
        ]);
    }
}
