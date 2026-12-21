<?php

namespace Database\Factories;

use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<TimeboxItem>
 */
class TimeboxItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = Carbon::instance(fake()->dateTimeBetween('now', '+2 weeks'))->setTime(fake()->numberBetween(8, 16), 0);

        return [
            'timebox_calendar_id' => TimeboxCalendar::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(fake()->randomElement([15, 30, 45, 60, 90])),
        ];
    }
}
