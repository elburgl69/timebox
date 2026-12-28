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

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

/**
 * The personal details from requirement 5.2, filled in.
 *
 * @return array<string, string>
 */
function personalDetails(): array
{
    return [
        'roepnaam' => 'Leo',
        'tussenvoegsel' => 'van',
        'naam' => 'Elburg',
        'adres' => 'Dorpsstraat 1',
        'postcode' => '1234 AB',
        'woonplaats' => 'Utrecht',
        'mobiel' => '+31612345678',
        'telefoon' => '0301234567',
        'land' => 'Nederland',
    ];
}

test('personal details can be saved on the profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            ...personalDetails(),
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->only(array_keys(personalDetails())))->toBe(personalDetails());
});

test('personal details can be cleared', function () {
    $user = User::factory()->create(personalDetails());

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            ...array_fill_keys(array_keys(personalDetails()), null),
        ])
        ->assertSessionHasNoErrors();

    expect(array_filter($user->refresh()->only(array_keys(personalDetails()))))->toBe([]);
});

test('personal details longer than the requirements allow are rejected', function (string $field, int $length) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            $field => str_repeat('a', $length),
        ])
        ->assertSessionHasErrors($field);
})->with([
    'postcode' => ['postcode', 8],
    'roepnaam' => ['roepnaam', 41],
    'tussenvoegsel' => ['tussenvoegsel', 26],
    'mobiel' => ['mobiel', 16],
    'telefoon' => ['telefoon', 16],
]);
