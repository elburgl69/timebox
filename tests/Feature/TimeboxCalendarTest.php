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

use App\Models\TimeboxCalendar;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('a user has one timebox calendar', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();

    expect($user->timeboxCalendar->is($calendar))->toBeTrue()
        ->and($calendar->user->is($user))->toBeTrue();
});

test('a user cannot have a second timebox calendar', function () {
    $user = User::factory()->create();
    TimeboxCalendar::factory()->for($user)->create();

    TimeboxCalendar::factory()->for($user)->create();
})->throws(UniqueConstraintViolationException::class);
