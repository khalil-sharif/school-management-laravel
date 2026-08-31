<?php

namespace Database\Factories;

use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Period>
 */
class PeriodFactory extends Factory
{
    protected $model = Period::class;

    public function definition(): array
    {
        $order = fake()->numberBetween(1, 8);
        $startHour = 7 + $order;

        return [
            'name' => 'Period '.$order,
            'start_time' => sprintf('%02d:00', $startHour),
            'end_time' => sprintf('%02d:45', $startHour),
            'order' => $order,
            'is_break' => false,
        ];
    }

    public function break(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Break',
            'is_break' => true,
        ]);
    }
}
