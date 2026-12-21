<?php

namespace Database\Factories;

use App\Models\TodoItem;
use App\Models\TodoLogEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TodoLogEntry>
 */
class TodoLogEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'todo_item_id' => TodoItem::factory(),
            'user_id' => fn (array $attributes) => TodoItem::whereKey($attributes['todo_item_id'])->firstOrFail()->user_id,
            'logged_at' => now(),
            'log' => fake()->paragraph(),
        ];
    }
}
