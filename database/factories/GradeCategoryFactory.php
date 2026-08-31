<?php

namespace Database\Factories;

use App\Models\GradeCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GradeCategory>
 */
class GradeCategoryFactory extends Factory
{
    protected $model = GradeCategory::class;

    public function definition(): array
    {
        $name = fake()->randomElement(['Quiz', 'Assignment', 'Midterm', 'Final', 'Project', 'Participation']);

        return [
            'name' => $name,
            'weight' => fake()->randomElement([10, 15, 20, 25, 30]),
            'max_marks' => fake()->randomElement([20, 50, 100]),
        ];
    }
}
