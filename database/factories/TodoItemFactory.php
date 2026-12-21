<?php

namespace Database\Factories;

use App\Models\TodoItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TodoItem>
 */
class TodoItemFactory extends Factory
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
}
