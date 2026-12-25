<?php

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * Define the model's default state: an open invitation to a new organisation.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invitable_type' => (new Organisation)->getMorphClass(),
            'invitable_id' => Organisation::factory(),
            'email' => Str::lower(fake()->unique()->safeEmail()),
            'inviter_id' => User::factory(),
            'is_admin' => false,
            'token_hash' => Invitation::hashToken(Str::random(64)),
            'expires_at' => now()->addDays(7),
        ];
    }

    /**
     * An invitation whose link carries this token.
     */
    public function withToken(string $token): static
    {
        return $this->state(['token_hash' => Invitation::hashToken($token)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }

    public function accepted(): static
    {
        return $this->state(['accepted_at' => now()]);
    }
}
