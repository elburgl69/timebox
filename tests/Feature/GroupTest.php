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

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('a group has an owner and members', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();

    $group = Group::factory()->for($owner, 'owner')->create();
    $group->members()->attach([$owner->id, $member->id]);

    expect($group->owner->is($owner))->toBeTrue()
        ->and($owner->ownedGroups->pluck('id')->all())->toBe([$group->id])
        ->and($group->members->pluck('id')->sort()->values()->all())->toBe([$owner->id, $member->id])
        ->and($member->groups->pluck('id')->all())->toBe([$group->id]);
});

test('a new group gets an uppercase group code', function () {
    $group = Group::factory()->create(['code' => null]);

    expect($group->code)->toMatch('/^[A-Z0-9]{8}$/');
});

test('two groups cannot share a group code', function () {
    Group::factory()->create(['code' => 'ABCDEFGH']);

    Group::factory()->create(['code' => 'ABCDEFGH']);
})->throws(UniqueConstraintViolationException::class);

test('a user can only be a member of a group once', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create();

    $group->members()->attach($user);
    $group->members()->attach($user);
})->throws(UniqueConstraintViolationException::class);
