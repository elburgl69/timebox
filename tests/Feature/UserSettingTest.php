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

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\UniqueConstraintViolationException;

test('new settings start with the default values', function () {
    $user = User::factory()->create();

    $settings = $user->settings()->create()->refresh();

    expect($settings->new_item_minutes)->toBe(90)
        ->and($settings->calendar_interval_minutes)->toBe(15)
        ->and($settings->calendar_days)->toBe(5)
        ->and($settings->work_day_starts_at)->toBe('08:00')
        ->and($settings->work_day_ends_at)->toBe('17:00')
        ->and($settings->workdays)->toBe([1, 2, 3, 4, 5])
        ->and($settings->use_available_time)->toBeFalse()
        ->and($settings->reserve_log_time)->toBeTrue()
        ->and($settings->log_time_minutes)->toBe(5);
});

test('settings belong to a user and store changed values', function () {
    $user = User::factory()->create();

    UserSetting::factory()->for($user)->create([
        'new_item_minutes' => 45,
        'calendar_interval_minutes' => 30,
        'calendar_days' => 7,
        'work_day_starts_at' => '07:30',
        'work_day_ends_at' => '16:00',
        'workdays' => [1, 2, 3, 4],
    ]);

    $settings = $user->settings()->firstOrFail();

    expect($settings->user->is($user))->toBeTrue()
        ->and($settings->new_item_minutes)->toBe(45)
        ->and($settings->calendar_interval_minutes)->toBe(30)
        ->and($settings->calendar_days)->toBe(7)
        ->and($settings->work_day_starts_at)->toBe('07:30')
        ->and($settings->work_day_ends_at)->toBe('16:00')
        ->and($settings->workdays)->toBe([1, 2, 3, 4]);
});

test('a user cannot have a second settings row', function () {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create();

    UserSetting::factory()->for($user)->create();
})->throws(UniqueConstraintViolationException::class);

test('work days are given in FullCalendar numbering, with Sunday as 0', function () {
    $settings = new UserSetting(['workdays' => [7, 1, 2]]);

    expect($settings->fullCalendarWorkdays())->toBe([0, 1, 2]);
});
