<?php

namespace Database\Factories;

use App\Enums\FeeFrequency;
use App\Models\FeeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FeeType>
 */
class FeeTypeFactory extends Factory
{
    protected $model = FeeType::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Tuition Fee', 'Admission Fee', 'Examination Fee', 'Library Fee',
            'Laboratory Fee', 'Transport Fee', 'Sports Fee', 'Technology Fee',
        ]);

        return [
            'name' => $name,
            'description' => $name.' charged per term.',
            'amount' => fake()->randomElement([50, 100, 150, 200, 300, 500]),
            'frequency' => fake()->randomElement(FeeFrequency::cases()),
        ];
    }
}
