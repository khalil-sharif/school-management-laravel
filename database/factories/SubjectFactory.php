<?php

namespace Database\Factories;

use App\Enums\SubjectType;
use App\Models\ClassRoom;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Mathematics', 'English', 'Science', 'History', 'Geography',
            'Physics', 'Chemistry', 'Biology', 'Computer Science', 'Art',
            'Physical Education', 'Music', 'Economics', 'Civics', 'Literature',
        ]);

        return [
            'class_room_id' => ClassRoom::factory(),
            'name' => $name,
            'code' => strtoupper(Str::substr($name, 0, 3)).'-'.fake()->numberBetween(100, 999),
            'type' => fake()->randomElement(SubjectType::cases()),
            'credit_hours' => fake()->numberBetween(1, 5),
            'max_marks' => 100,
            'pass_marks' => 40,
        ];
    }

    public function core(): static
    {
        return $this->state(fn (array $attributes) => ['type' => SubjectType::Core]);
    }

    public function elective(): static
    {
        return $this->state(fn (array $attributes) => ['type' => SubjectType::Elective]);
    }
}
