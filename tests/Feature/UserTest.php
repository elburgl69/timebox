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

use App\Models\FocusItem;
use App\Models\User;

test('a user stores the profile fields from the requirements', function () {
    $user = User::factory()->create([
        'roepnaam' => 'Leo',
        'tussenvoegsel' => 'van',
        'naam' => 'Elburg',
        'adres' => 'Dorpsstraat 1',
        'postcode' => '1234 AB',
        'woonplaats' => 'Utrecht',
        'mobiel' => '0612345678',
        'telefoon' => '0301234567',
        'land' => 'Nederland',
        'beheerder' => true,
    ]);

    $user->refresh();

    expect($user->only([
        'roepnaam', 'tussenvoegsel', 'naam', 'adres', 'postcode',
        'woonplaats', 'mobiel', 'telefoon', 'land', 'beheerder',
    ]))->toBe([
        'roepnaam' => 'Leo',
        'tussenvoegsel' => 'van',
        'naam' => 'Elburg',
        'adres' => 'Dorpsstraat 1',
        'postcode' => '1234 AB',
        'woonplaats' => 'Utrecht',
        'mobiel' => '0612345678',
        'telefoon' => '0301234567',
        'land' => 'Nederland',
        'beheerder' => true,
    ]);
});

test('a new user is not a beheerder and has no profile details yet', function () {
    $user = User::factory()->create();

    $user->refresh();

    expect($user->beheerder)->toBeFalse()
        ->and($user->roepnaam)->toBeNull()
        ->and($user->postcode)->toBeNull();
});

test('a user has the focus items assigned to them and the ones they created', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $focusItem = FocusItem::factory()->create([
        'creating_user_id' => $creator->id,
        'user_id' => $assignee->id,
    ]);

    expect($assignee->focusItems->pluck('id')->all())->toBe([$focusItem->id])
        ->and($creator->createdFocusItems->pluck('id')->all())->toBe([$focusItem->id])
        ->and($creator->focusItems)->toBeEmpty();
});
