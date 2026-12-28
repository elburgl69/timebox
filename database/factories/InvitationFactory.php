<?php

/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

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

    /**
     * An invitation whose link expired yesterday, without an answer.
     */
    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }

    /**
     * An invitation that has been accepted.
     */
    public function accepted(): static
    {
        return $this->state(['accepted_at' => now()]);
    }
}
