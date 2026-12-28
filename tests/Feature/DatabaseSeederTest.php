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
use App\Models\FocusLogEntry;
use App\Models\Group;
use App\Models\Organisation;
use App\Models\TimeboxItem;
use App\Models\User;

test('the database seeder runs and seeds a group and an organisation', function () {
    $this->seed();

    expect(Group::sole()->code)->toMatch('/^[A-Z0-9]{8}$/')
        ->and(Organisation::sole()->admins)->toHaveCount(1);
});

test('the seeded user is an application administrator', function () {
    $this->seed();

    expect(User::sole()->can('manage-application'))->toBeTrue();
});

test('the database seeder starts the user without focus items or time boxes', function () {
    $this->seed();

    $user = User::sole();

    expect(FocusItem::count())->toBe(0)
        ->and(FocusLogEntry::count())->toBe(0)
        ->and(TimeboxItem::count())->toBe(0)
        ->and($user->timeboxCalendar)->not->toBeNull()
        ->and($user->settings)->not->toBeNull();
});

test('the seed data uses neutral demo names, because the repository is public', function () {
    $this->seed();

    expect(User::sole()->only(['name', 'email']))->toBe(['name' => 'Demo User', 'email' => 'leo@example.com'])
        ->and(Organisation::sole()->name)->toBe('Example Organisation')
        ->and(Group::sole()->name)->toBe('Example Group');
});
