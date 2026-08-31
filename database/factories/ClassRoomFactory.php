<?php

namespace Database\Factories;

use App\Models\ClassRoom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ClassRoom>
 */
class ClassRoomFactory extends Factory
{
    protected $model = ClassRoom::class;

    public function definition(): array
    {
        $level = fake()->numberBetween(1, 12);

        return [
            'name' => 'Grade '.$level,
            'code' => 'G'.$level,
            'level' => $level,
            'description' => 'Academic grade level '.$level,
        ];
    }

    public function level(int $level): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Grade '.$level,
            'code' => 'G'.$level,
            'level' => $level,
        ]);
    }
}
