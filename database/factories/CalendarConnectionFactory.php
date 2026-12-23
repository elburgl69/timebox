<?php

namespace Database\Factories;

use App\Models\CalendarConnection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarConnection>
 */
class CalendarConnectionFactory extends Factory
{
    /**
     * Define the model's default state: a Microsoft connection with a token that is still valid.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => CalendarConnection::MICROSOFT,
            'account_id' => fake()->uuid(),
            'account_email' => fake()->safeEmail(),
            'account_name' => fake()->name(),
            'access_token' => 'access-'.fake()->sha1(),
            'refresh_token' => 'refresh-'.fake()->sha1(),
            'token_expires_at' => now()->addHour(),
            'needs_reconnect' => false,
        ];
    }

    /**
     * A connection whose access token has expired, so it has to be refreshed first.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => ['token_expires_at' => now()->subMinute()]);
    }
}
