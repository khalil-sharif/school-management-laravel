<?php

namespace Database\Factories;

use App\Models\Fee;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FeePayment>
 */
class FeePaymentFactory extends Factory
{
    protected $model = FeePayment::class;

    public function definition(): array
    {
        return [
            'fee_id' => Fee::factory(),
            'student_id' => Student::factory(),
            'amount' => fake()->randomElement([50, 100, 150, 200]),
            'method' => fake()->randomElement(['card', 'cash', 'bank_transfer']),
            'transaction_reference' => 'RCP-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'stripe_payment_intent_id' => 'pi_'.Str::random(24),
            'paid_at' => fake()->dateTimeBetween('-2 months', 'now'),
            'received_by' => User::factory(),
        ];
    }
}
