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

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('an organisation has members, some of them administrators', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();

    $organisation = Organisation::factory()->create();
    $organisation->members()->attach($admin, ['is_admin' => true]);
    $organisation->members()->attach($member);

    expect($organisation->members->pluck('id')->sort()->values()->all())->toBe([$admin->id, $member->id])
        ->and($organisation->admins->pluck('id')->all())->toBe([$admin->id])
        ->and($member->organisations->pluck('id')->all())->toBe([$organisation->id])
        ->and($member->organisations->first()->pivot->is_admin)->toBeFalse();
});

test('a user can only be a member of an organisation once', function () {
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create();

    $organisation->members()->attach($user);
    $organisation->members()->attach($user);
})->throws(UniqueConstraintViolationException::class);

test('a user can belong to several organisations, administering some of them', function () {
    $user = User::factory()->create();
    $first = Organisation::factory()->create();
    $second = Organisation::factory()->create();

    $first->members()->attach($user, ['is_admin' => true]);
    $second->members()->attach($user);

    expect($user->organisations()->pluck('organisations.id')->sort()->values()->all())->toBe([$first->id, $second->id])
        ->and($user->administeredOrganisations()->pluck('organisations.id')->all())->toBe([$first->id]);
});
