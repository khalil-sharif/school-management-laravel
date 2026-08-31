<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\Section;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Section>
 */
class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        return [
            'class_room_id' => ClassRoom::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'class_teacher_id' => Teacher::factory(),
            'name' => fake()->randomElement(['A', 'B', 'C', 'D']),
            'capacity' => fake()->numberBetween(25, 40),
        ];
    }

    public function named(string $name): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $name,
        ]);
    }
}
