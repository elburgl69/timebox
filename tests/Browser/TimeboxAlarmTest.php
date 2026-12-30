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
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;

/**
 * A time box that began 10 minutes ago and runs for an hour, in the user's time zone, for a focus item of their own.
 *
 * @param  array<string, mixed>  $attributes
 */
function runningTimebox(User $user, string $title, array $attributes = []): TimeboxItem
{
    $start = now($user->timeboxSettings()->timezone)->subMinutes(10)->startOfMinute();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => $user->id, 'title' => $title]);

    return TimeboxItem::factory()->for(TimeboxCalendar::query()->firstOrCreate(['user_id' => $user->id]))->create([
        'focus_item_id' => $focusItem->id,
        'title' => $title,
        'starts_at' => $start->format('Y-m-d H:i:s'),
        'ends_at' => $start->copy()->addHour()->format('Y-m-d H:i:s'),
        ...$attributes,
    ]);
}

/**
 * A JavaScript expression: whether the focus item dialog is open on its Log tab.
 */
function logTabIsOpen(): string
{
    return "document.querySelector('[data-test=focus-item-dialog] [data-test=focus-log-form]') !== null";
}

test('the start button of a running time box starts work on it, which the log records', function () {
    $user = User::factory()->create();
    $timeboxItem = runningTimebox($user, 'Quarterly report');

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();

    $page->click('@timebox-start');

    expect(waitUntil($page, "document.querySelector('[data-test=timebox-stop]') !== null"))->toBeTrue();
    $page->assertNotPresent('@focus-item-dialog');
    expect($timeboxItem->fresh()->started_at)->not->toBeNull()
        ->and(FocusLogEntry::sole()->log)->toStartWith('Started working on this time box');
});

test('when the alarm of a started time box goes while the calendar is open, the log of its focus item opens', function () {
    $user = User::factory()->create();
    runningTimebox($user, 'Quarterly report', ['started_at' => now()->subMinutes(5), 'alarm_at' => now()->addSeconds(6)]);

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();
    $page->assertNotPresent('@focus-item-dialog');

    expect(waitUntil($page, logTabIsOpen()))->toBeTrue()
        ->and(waitUntil($page, "document.querySelector('[data-test=focus-log-text] textarea, textarea[data-test=focus-log-text]')?.value.startsWith('Just spent')"))->toBeTrue();
});

test('stopping a started time box records it and opens the log', function () {
    $user = User::factory()->create();
    $timeboxItem = runningTimebox($user, 'Quarterly report', ['started_at' => now()->subMinutes(5), 'alarm_at' => now()->addMinutes(40)]);

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();

    $page->click('@timebox-stop');

    expect(waitUntil($page, logTabIsOpen()))->toBeTrue();
    expect($timeboxItem->fresh()->started_at)->toBeNull()
        ->and(FocusLogEntry::sole()->log)->toStartWith('Stopped working after');
});
