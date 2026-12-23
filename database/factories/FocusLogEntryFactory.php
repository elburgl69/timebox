<?php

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
