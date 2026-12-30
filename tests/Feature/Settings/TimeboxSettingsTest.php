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

use App\Models\ApplicationSetting;
use App\Models\User;
use App\Models\UserSetting;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Valid timebox settings, with every field changed from its default.
 *
 * @return array<string, mixed>
 */
function timeboxSettings(): array
{
    return [
        'new_item_minutes' => 60,
        'calendar_interval_minutes' => 30,
        'calendar_days' => 3,
        'work_day_starts_at' => '07:00',
        'work_day_ends_at' => '15:00',
        'workdays' => [1, 2, 3, 4, 6],
        'timezone' => 'Europe/London',
        'use_available_time' => true,
        'reserve_log_time' => false,
        'log_time_minutes' => 10,
    ];
}

test('the timebox settings page shows the user\'s settings', function () {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create(timeboxSettings());

    $this->actingAs($user)
        ->get(route('timebox-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Timebox')
            ->where('settings', timeboxSettings())
            ->where('timezones', fn ($timezones) => collect($timezones)->contains('Europe/Amsterdam'))
        );
});

test('users without settings get the application defaults', function () {
    ApplicationSetting::current()->update(['default_calendar_days' => 4]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('timebox-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('settings.calendar_days', 4));

    expect($user->settings()->count())->toBe(1);
});

test('the timebox settings can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('timebox-settings.update'), [...timeboxSettings(), 'workdays' => [6, 1, 3, 2, 4]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('timebox-settings.edit'));

    expect($user->settings->refresh()->only(array_keys(timeboxSettings())))->toBe(timeboxSettings());
});

test('invalid timebox settings are rejected', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->create())
        ->patch(route('timebox-settings.update'), [...timeboxSettings(), $field => $value])
        ->assertSessionHasErrors($field);
})->with([
    'unknown interval' => ['calendar_interval_minutes', 7],
    'too few days' => ['calendar_days', 0],
    'too many days' => ['calendar_days', 8],
    'item too short' => ['new_item_minutes', 4],
    'not a time' => ['work_day_starts_at', '25:00'],
    'end before start' => ['work_day_ends_at', '06:30'],
    'no workdays' => ['workdays', []],
    'unknown time zone' => ['timezone', 'Europe/Atlantis'],
    'use available time not a boolean' => ['use_available_time', 'maybe'],
    'reserve log time not a boolean' => ['reserve_log_time', 'maybe'],
    'no log time' => ['log_time_minutes', 0],
    'log time over an hour' => ['log_time_minutes', 61],
]);

test('workdays must be weekday numbers', function () {
    $this->actingAs(User::factory()->create())
        ->patch(route('timebox-settings.update'), [...timeboxSettings(), 'workdays' => [1, 8]])
        ->assertSessionHasErrors('workdays.1');
});

test('guests are sent to the login page from the timebox settings', function () {
    $this->get(route('timebox-settings.edit'))->assertRedirect(route('login'));
});

test('a work day that ends before it starts gets a clear message', function () {
    $this->actingAs(User::factory()->create())
        ->patch(route('timebox-settings.update'), [...timeboxSettings(), 'work_day_ends_at' => '06:30'])
        ->assertSessionHasErrors(['work_day_ends_at' => 'The work day must end after it starts.']);
});
