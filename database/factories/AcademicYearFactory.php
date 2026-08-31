<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-1 years', 'now');
        $startYear = (int) $start->format('Y');

        return [
            'name' => $startYear.'-'.($startYear + 1),
            'start_date' => $startYear.'-08-01',
            'end_date' => ($startYear + 1).'-06-30',
            'is_current' => false,
        ];
    }

    public function current(): static
    {
        $year = (int) now()->format('Y');

        return $this->state(fn (array $attributes) => [
            'name' => $year.'-'.($year + 1),
            'start_date' => $year.'-08-01',
            'end_date' => ($year + 1).'-06-30',
            'is_current' => true,
        ]);
    }
}
