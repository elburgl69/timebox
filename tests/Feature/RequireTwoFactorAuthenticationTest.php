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

/**
 * Make two-factor authentication mandatory for every user (spec 1.3), or optional again with false.
 */
function requireTwoFactor(bool $required = true): void
{
    ApplicationSetting::current()->update(['require_two_factor' => $required]);
}

test('when two-factor authentication is required, users without it are sent to the security page', function () {
    requireTwoFactor();

    $this->actingAs(User::factory()->create())
        ->get(route('calendar'))
        ->assertRedirect(route('security.edit'))
        ->assertInertiaFlash('toast.type', 'warning');
});

test('users without two-factor authentication can still set it up and log out', function () {
    requireTwoFactor();
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk();
    $this->actingAs($user)->get(route('password.confirm'))->assertOk();
    $this->actingAs($user)->post(route('logout'))->assertRedirect();

    $this->assertGuest();
});

test('users with two-factor authentication are not redirected', function () {
    requireTwoFactor();

    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('calendar'))
        ->assertOk();
});

test('when two-factor authentication is optional, nobody is redirected', function () {
    requireTwoFactor(false);

    $this->actingAs(User::factory()->create())
        ->get(route('calendar'))
        ->assertOk();
});

test('guests are not affected', function () {
    requireTwoFactor();

    $this->get(route('login'))->assertOk();
});
