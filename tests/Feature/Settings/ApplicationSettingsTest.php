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
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Valid application settings, with every field changed from its default.
 *
 * @return array<string, mixed>
 */
function applicationSettings(): array
{
    return [
        'require_two_factor' => true,
        'registration_open' => false,
        'invitation_valid_days' => 14,
        'default_organisation_seat_limit' => 25,
        'default_new_item_minutes' => 45,
        'default_calendar_interval_minutes' => 30,
        'default_calendar_days' => 3,
        'default_work_day_starts_at' => '07:30',
        'default_work_day_ends_at' => '15:30',
        'default_workdays' => [1, 2, 3, 4],
        'default_timezone' => 'Europe/London',
        'default_use_available_time' => true,
        'default_reserve_log_time' => false,
        'default_log_time_minutes' => 10,
    ];
}

test('administrators see the application settings', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('application-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Application')
            ->where('timezones', fn ($timezones) => collect($timezones)->contains('Europe/Amsterdam'))
            ->where('settings', [
                'require_two_factor' => false,
                'registration_open' => true,
                'invitation_valid_days' => 7,
                'default_organisation_seat_limit' => null,
                'default_new_item_minutes' => 90,
                'default_calendar_interval_minutes' => 15,
                'default_calendar_days' => 5,
                'default_work_day_starts_at' => '08:00',
                'default_work_day_ends_at' => '17:00',
                'default_workdays' => [1, 2, 3, 4, 5],
                'default_timezone' => 'Europe/Amsterdam',
                'default_use_available_time' => false,
                'default_reserve_log_time' => true,
                'default_log_time_minutes' => 5,
            ])
        );
});

test('administrators can update the application settings', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('application-settings.update'), applicationSettings())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('application-settings.edit'));

    $settings = ApplicationSetting::current()->fresh();

    expect($settings->require_two_factor)->toBeTrue()
        ->and($settings->registration_open)->toBeFalse()
        ->and($settings->invitation_valid_days)->toBe(14)
        ->and($settings->default_organisation_seat_limit)->toBe(25)
        ->and($settings->newUserSettingDefaults())->toBe([
            'new_item_minutes' => 45,
            'calendar_interval_minutes' => 30,
            'calendar_days' => 3,
            'work_day_starts_at' => '07:30',
            'work_day_ends_at' => '15:30',
            'workdays' => [1, 2, 3, 4],
            'timezone' => 'Europe/London',
            'use_available_time' => true,
            'reserve_log_time' => false,
            'log_time_minutes' => 10,
        ]);
});

test('invalid application settings are rejected', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('application-settings.update'), [...applicationSettings(), $field => $value])
        ->assertSessionHasErrors($field);
})->with([
    'unknown interval' => ['default_calendar_interval_minutes', 7],
    'too many days' => ['default_calendar_days', 8],
    'end before start' => ['default_work_day_ends_at', '07:00'],
    'no workdays' => ['default_workdays', []],
    'unknown time zone' => ['default_timezone', 'Mars/Olympus'],
    'not a boolean' => ['require_two_factor', 'maybe'],
    'invitations valid for no days' => ['invitation_valid_days', 0],
    'invitations valid too long' => ['invitation_valid_days', 91],
    'no seats' => ['default_organisation_seat_limit', 0],
    'no log time' => ['default_log_time_minutes', 0],
]);

test('users who are not administrators cannot see or change the application settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('application-settings.edit'))->assertForbidden();
    $this->actingAs($user)->patch(route('application-settings.update'), applicationSettings())->assertForbidden();

    expect(ApplicationSetting::current()->fresh()->registration_open)->toBeTrue();
});

test('guests are sent to the login page', function () {
    $this->get(route('application-settings.edit'))->assertRedirect(route('login'));
});

test('the shared props say whether the user can manage the application', function (bool $isAdministrator) {
    $this->actingAs(User::factory()->state(['beheerder' => $isAdministrator])->create())
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canManageApplication', $isAdministrator));
})->with([
    'administrator' => true,
    'other user' => false,
]);

test('a default work day that ends before it starts gets a clear message', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('application-settings.update'), [...applicationSettings(), 'default_work_day_ends_at' => '07:00'])
        ->assertSessionHasErrors(['default_work_day_ends_at' => 'The work day must end after it starts.']);
});
