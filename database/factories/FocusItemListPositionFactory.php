<?php

namespace Database\Factories;

use App\Models\FocusItem;
use App\Models\FocusItemListPosition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FocusItemListPosition>
 */
class FocusItemListPositionFactory extends Factory
{
    /**
     * Define the model's default state: a focus item of the user's own, placed first in their list.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'focus_item_id' => fn (array $attributes) => FocusItem::factory()->create(['creating_user_id' => $attributes['user_id']])->id,
            'position' => 1,
        ];
    }
}
