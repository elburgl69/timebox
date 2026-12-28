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
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['app.locale' => 'nl', 'app.fallback_locale' => 'en']);
});

test('guests get the default locale', function () {
    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'nl')
            ->where('locales', [
                ['code' => 'nl', 'label' => 'Nederlands'],
                ['code' => 'en', 'label' => 'English'],
            ])
        );
});

test('the locale cookie picks the language', function () {
    $this->withUnencryptedCookie('locale', 'en')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('an unknown locale in the cookie is ignored', function () {
    $this->withUnencryptedCookie('locale', 'fr')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'nl'));
});

test('a user\'s saved locale wins over the cookie', function () {
    $this->actingAs(User::factory()->create(['locale' => 'en']))
        ->withUnencryptedCookie('locale', 'nl')
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('guests can change the locale, which is kept in a cookie', function () {
    $this->from(route('login'))
        ->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'))
        ->assertPlainCookie('locale', 'en');
});

test('signed-in users keep the chosen locale on their account', function () {
    $user = User::factory()->create(['locale' => 'nl']);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('calendar'))
        ->assertPlainCookie('locale', 'en');

    expect($user->refresh()->locale)->toBe('en');
});

test('an unknown locale is rejected', function () {
    $this->put(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');
});

test('new users keep the locale they registered in', function () {
    $this->withUnencryptedCookie('locale', 'en')->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'membership_type' => 'personal',
    ]);

    expect(User::sole()->locale)->toBe('en');
});

test('validation messages are in Dutch when the locale is Dutch', function () {
    $user = User::factory()->create(['locale' => 'nl']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'postcode' => '12345678'])
        ->assertSessionHasErrors(['postcode' => 'Postcode mag niet uit meer dan 7 tekens bestaan.']);
});
