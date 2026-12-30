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

use App\Enums\SubscriptionType;
use App\Models\ApplicationSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

/**
 * A valid registration payload, with the given fields overridden.
 *
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function registration(array $overrides = []): array
{
    return [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'membership_type' => 'personal',
        ...$overrides,
    ];
}

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register and are sent to the payment page', function () {
    $response = $this->post(route('register.store'), registration());

    $this->assertAuthenticated();
    $response->assertRedirect(route('subscription.payment', absolute: false));
});

test('new users get a timebox calendar and default settings', function () {
    $this->post(route('register.store'), registration());

    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->timeboxCalendar)->not->toBeNull()
        ->and($user->settings)->not->toBeNull()
        ->and($user->settings->refresh()->calendar_days)->toBe(5);
});

test('new users get an unpaid subscription for the chosen membership model', function (SubscriptionType $type) {
    $this->post(route('register.store'), registration([
        'membership_type' => $type->value,
        'group_name' => 'Book club',
        'organisation_name' => 'Acme',
    ]))->assertSessionHasNoErrors();

    $subscription = User::where('email', 'test@example.com')->firstOrFail()->subscriptions()->sole();

    expect($subscription->type)->toBe($type)
        ->and($subscription->trial)->toBeFalse()
        ->and($subscription->valid_until)->toBeNull()
        ->and($subscription->isAwaitingPayment())->toBeTrue();
})->with(SubscriptionType::cases());

test('personal users get no group or organisation', function () {
    $this->post(route('register.store'), registration(['group_name' => 'Ignored']));

    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->groups)->toBeEmpty()
        ->and($user->organisations)->toBeEmpty();
});

test('group users create a group they own and administer', function () {
    $this->post(route('register.store'), registration([
        'membership_type' => 'group',
        'group_name' => 'Book club',
    ]));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    $group = $user->ownedGroups()->sole();

    expect($group->name)->toBe('Book club')
        ->and($group->code)->toMatch('/^[A-Z0-9]{8}$/')
        ->and($user->groups->pluck('id')->all())->toBe([$group->id])
        ->and($group->admins()->sole()->is($user))->toBeTrue();
});

test('organisation users create an organisation they administer', function () {
    $this->post(route('register.store'), registration([
        'membership_type' => 'organisation',
        'organisation_name' => 'Acme',
    ]));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    $organisation = $user->organisations()->sole();

    expect($organisation->name)->toBe('Acme')
        ->and($organisation->pivot->is_admin)->toBeTrue();
});

test('a new organisation gets the application\'s default seat limit', function () {
    ApplicationSetting::current()->update(['default_organisation_seat_limit' => 10]);

    $this->post(route('register.store'), registration([
        'membership_type' => 'organisation',
        'organisation_name' => 'Acme',
    ]));

    expect(User::where('email', 'test@example.com')->firstOrFail()->organisations()->sole()->seat_limit)->toBe(10);
});

test('registration is rejected without a valid membership model', function (array $overrides, string $field) {
    $this->post(route('register.store'), registration($overrides))
        ->assertSessionHasErrors($field);

    $this->assertGuest();
})->with([
    'missing membership model' => [['membership_type' => ''], 'membership_type'],
    'unknown membership model' => [['membership_type' => 'family'], 'membership_type'],
    'group without a name' => [['membership_type' => 'group', 'group_name' => ''], 'group_name'],
    'group name too long' => [['membership_type' => 'group', 'group_name' => str_repeat('a', 81)], 'group_name'],
    'organisation without a name' => [['membership_type' => 'organisation', 'organisation_name' => ''], 'organisation_name'],
]);

test('new users start with the application\'s default timebox settings', function () {
    ApplicationSetting::current()->update([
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
    ]);

    $this->post(route('register.store'), registration());

    $settings = User::where('email', 'test@example.com')->firstOrFail()->settings->refresh();

    expect($settings->only(['new_item_minutes', 'calendar_interval_minutes', 'calendar_days', 'work_day_starts_at', 'work_day_ends_at', 'workdays', 'timezone', 'use_available_time', 'reserve_log_time', 'log_time_minutes']))
        ->toBe([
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

test('nobody can register while registration is closed', function () {
    ApplicationSetting::current()->update(['registration_open' => false]);

    $this->get(route('register'))->assertNotFound();
    $this->post(route('register.store'), registration())->assertNotFound();

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('the shared props say whether registration is open', function (bool $isOpen) {
    ApplicationSetting::current()->update(['registration_open' => $isOpen]);

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('canRegister', $isOpen));
})->with([
    'open' => true,
    'closed' => false,
]);
