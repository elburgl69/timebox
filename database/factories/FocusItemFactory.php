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

use App\Models\FocusItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FocusItem>
 */
class FocusItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * By default the item is created by and assigned to the same user.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'creating_user_id' => User::factory(),
            'user_id' => fn (array $attributes) => $attributes['creating_user_id'],
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
        ];
    }

    /**
     * Delegated to someone who has accepted it, so it is in their focus item list.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => ['accepted_at' => now()]);
    }
}
