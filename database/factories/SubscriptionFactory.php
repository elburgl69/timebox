<?php

namespace Database\Factories;

use App\Enums\SubscriptionType;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => SubscriptionType::Personal,
            'valid_until' => now()->addYear()->toDateString(),
        ];
    }

    /**
     * A subscription that has been chosen but not paid yet, so it has no validity date.
     */
    public function awaitingPayment(): static
    {
        return $this->state(fn (): array => [
            'valid_until' => null,
            'trial' => false,
            'paid_at' => null,
        ]);
    }
}
