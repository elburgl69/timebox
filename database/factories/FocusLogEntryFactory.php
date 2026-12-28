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
use App\Models\FocusLogEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FocusLogEntry>
 */
class FocusLogEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'focus_item_id' => FocusItem::factory(),
            'user_id' => fn (array $attributes) => FocusItem::whereKey($attributes['focus_item_id'])->firstOrFail()->user_id,
            'logged_at' => now(),
            'log' => fake()->paragraph(),
        ];
    }
}
