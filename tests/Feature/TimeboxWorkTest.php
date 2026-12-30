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
use Illuminate\Support\Carbon;

/**
 * A time box from 10:00 to 11:00 on 6 January 2027 (wall-clock time) in the user's calendar, for a focus item of
 * their own. In Amsterdam, the default time zone, it ends at 10:00 UTC.
 *
 * @param  array<string, mixed>  $settings
 */
function timeboxToWorkOn(?User $user = null, array $settings = []): TimeboxItem
{
    $user ??= User::factory()->create();
    $user->timeboxSettings()->update($settings);
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => $user->id]);

    return TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create([
        'focus_item_id' => $focusItem->id,
        'starts_at' => '2027-01-06 10:00:00',
        'ends_at' => '2027-01-06 11:00:00',
    ]);
}

function ownerOf(TimeboxItem $timeboxItem): User
{
    return $timeboxItem->timeboxCalendar->user;
}

test('starting a time box logs the start and sets its alarm', function (array $settings, string $now, string $alarmAt) {
    $this->travelTo(Carbon::parse($now, 'UTC'));
    $timeboxItem = timeboxToWorkOn(settings: $settings);

    $this->actingAs(ownerOf($timeboxItem))
        ->from(route('calendar'))
        ->post(route('timebox-items.start', $timeboxItem))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    $timeboxItem->refresh();
    $entry = FocusLogEntry::sole();

    expect($timeboxItem->started_at?->utc()->toDateTimeString())->toBe(Carbon::parse($now, 'UTC')->toDateTimeString())
        ->and($timeboxItem->alarm_at?->utc()->toDateTimeString())->toBe($alarmAt)
        ->and($timeboxItem->alarm_sent_at)->toBeNull()
        ->and($entry->focus_item_id)->toBe($timeboxItem->focus_item_id)
        ->and($entry->user_id)->toBe(ownerOf($timeboxItem)->id)
        ->and($entry->logged_at->format('Y-m-d H:i'))->toBe(now(ownerOf($timeboxItem)->timeboxSettings()->timezone)->format('Y-m-d H:i'))
        ->and($entry->log)->toBe('Started working on this time box (10:00–11:00).');
})->with([
    'with time reserved for the log' => [['reserve_log_time' => true, 'log_time_minutes' => 5], '2027-01-06 09:05:00', '2027-01-06 09:55:00'],
    'without time reserved for the log' => [['reserve_log_time' => false, 'log_time_minutes' => 5], '2027-01-06 09:05:00', '2027-01-06 10:00:00'],
    'too late to reserve time' => [['reserve_log_time' => true, 'log_time_minutes' => 5], '2027-01-06 09:57:00', '2027-01-06 10:00:00'],
    'up to 15 minutes early' => [['reserve_log_time' => true, 'log_time_minutes' => 10], '2027-01-06 08:45:00', '2027-01-06 09:50:00'],
    'in the user\'s time zone' => [['timezone' => 'Europe/London', 'reserve_log_time' => true, 'log_time_minutes' => 5], '2027-01-06 10:05:00', '2027-01-06 10:55:00'],
]);

test('a time box can only be started from 15 minutes before it begins until it ends, and once', function (string $now, bool $started) {
    $this->travelTo(Carbon::parse($now, 'UTC'));
    $timeboxItem = timeboxToWorkOn();
    if ($started) {
        $timeboxItem->update(['started_at' => now()->subMinute(), 'alarm_at' => now()->addMinutes(30)]);
    }

    $this->actingAs(ownerOf($timeboxItem))
        ->post(route('timebox-items.start', $timeboxItem))
        ->assertSessionHasErrors('timebox');

    expect(FocusLogEntry::count())->toBe(0);
})->with([
    'more than 15 minutes early' => ['2027-01-06 08:44:00', false],
    'when it has ended' => ['2027-01-06 10:00:00', false],
    'when it was already started' => ['2027-01-06 09:10:00', true],
]);

test('only the owner of the calendar can start a time box, for a focus item whose log they write', function (Closure $timeboxItemFor) {
    $this->travelTo(Carbon::parse('2027-01-06 09:05:00', 'UTC'));
    $user = User::factory()->create();
    $timeboxItem = $timeboxItemFor($user);

    $this->actingAs($user)
        ->post(route('timebox-items.start', $timeboxItem))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('timebox-items.stop', $timeboxItem))
        ->assertForbidden();

    expect($timeboxItem->fresh()->started_at)->toBeNull();
})->with([
    'someone else\'s time box' => [fn (User $user) => timeboxToWorkOn()],
    'a time box without a focus item' => [fn (User $user) => tap(timeboxToWorkOn($user))->update(['focus_item_id' => null])],
    'a focus item delegated to someone else' => [function (User $user) {
        $timeboxItem = timeboxToWorkOn($user);
        $timeboxItem->focusItem->update(['user_id' => User::factory()->create()->id]);

        return $timeboxItem;
    }],
]);

test('stopping a started time box logs how long was worked and cancels its alarm', function () {
    $this->travelTo(Carbon::parse('2027-01-06 09:05:00', 'UTC'));
    $timeboxItem = timeboxToWorkOn();
    $this->actingAs(ownerOf($timeboxItem))->post(route('timebox-items.start', $timeboxItem));
    $this->travel(25)->minutes();

    $this->actingAs(ownerOf($timeboxItem))
        ->from(route('calendar'))
        ->post(route('timebox-items.stop', $timeboxItem))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    $timeboxItem->refresh();

    expect($timeboxItem->started_at)->toBeNull()
        ->and($timeboxItem->alarm_at)->toBeNull()
        ->and(FocusLogEntry::query()->latest('id')->first()->log)->toBe('Stopped working after 25 minutes.');
});

test('a time box can only be stopped while it runs, before its alarm went', function (Closure $state) {
    $this->travelTo(Carbon::parse('2027-01-06 09:30:00', 'UTC'));
    $timeboxItem = timeboxToWorkOn();
    $timeboxItem->update($state());

    $this->actingAs(ownerOf($timeboxItem))
        ->post(route('timebox-items.stop', $timeboxItem))
        ->assertSessionHasErrors('timebox');

    expect(FocusLogEntry::count())->toBe(0);
})->with([
    'not started' => [fn () => []],
    'after its alarm' => [fn () => ['started_at' => now()->subMinutes(30), 'alarm_at' => now()->subMinute(), 'alarm_sent_at' => now()->subMinute()]],
]);

test('moving a started time box moves its alarm, until the alarm went', function (bool $alarmSent, string $alarmAt) {
    $this->travelTo(Carbon::parse('2027-01-06 09:05:00', 'UTC'));
    $timeboxItem = timeboxToWorkOn();
    $this->actingAs(ownerOf($timeboxItem))->post(route('timebox-items.start', $timeboxItem));
    if ($alarmSent) {
        $timeboxItem->update(['alarm_sent_at' => now()]);
    }

    $this->actingAs(ownerOf($timeboxItem))
        ->patch(route('timebox-items.update', $timeboxItem), ['starts_at' => '2027-01-06T10:00:00', 'ends_at' => '2027-01-06T11:30:00'])
        ->assertSessionHasNoErrors();

    expect($timeboxItem->fresh()->alarm_at?->utc()->toDateTimeString())->toBe($alarmAt);
})->with([
    'before the alarm' => [false, '2027-01-06 10:25:00'],
    'after the alarm' => [true, '2027-01-06 09:55:00'],
]);
