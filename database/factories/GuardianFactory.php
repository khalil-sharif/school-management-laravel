<?php

namespace Database\Factories;

use App\Enums\GuardianRelation;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Guardian>
 */
class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'relation_to_student' => fake()->randomElement(GuardianRelation::cases()),
            'phone' => fake()->phoneNumber(),
            'occupation' => fake()->jobTitle(),
            'address' => fake()->address(),
        ];
    }

    public function withoutUser(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }
}
