<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Teacher>
 */
class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        $department = fake()->randomElement([
            'Mathematics', 'Science', 'Languages', 'Humanities',
            'Physical Education', 'Arts', 'Computer Science',
        ]);

        return [
            'user_id' => User::factory(),
            'employee_id' => 'EMP-'.fake()->unique()->numberBetween(1000, 9999),
            'qualification' => fake()->randomElement(['B.Ed', 'M.Ed', 'M.Sc', 'M.A', 'PhD']),
            'specialization' => fake()->randomElement([
                'Mathematics', 'Science', 'English', 'History', 'Geography',
                'Physics', 'Chemistry', 'Biology', 'Computer Science', 'Arts',
            ]),
            'department' => $department,
            'joining_date' => fake()->dateTimeBetween('-8 years', '-1 month')->format('Y-m-d'),
        ];
    }
}
