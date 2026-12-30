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
use App\Models\User;

test('the user a focus item is assigned to gets its log, newest first, and may add to it', function () {
    $user = User::factory()->create();
    $colleague = User::factory()->create(['name' => 'Daan Bakker']);
    $focusItem = FocusItem::factory()->create(['user_id' => $user->id]);
    $older = FocusLogEntry::factory()->for($focusItem)->for($colleague)->create(['logged_at' => '2027-01-05 09:00:00', 'log' => 'Asked for quotes.']);
    $newer = FocusLogEntry::factory()->for($focusItem)->for($user)->create(['logged_at' => '2027-01-06 14:30:00', 'log' => 'Compared the quotes.']);
    FocusLogEntry::factory()->create(['log' => 'Another focus item.']);

    $this->actingAs($user)
        ->getJson(route('focus-log-entries.index', $focusItem))
        ->assertOk()
        ->assertExactJson([
            'canLog' => true,
            'plannedMinutes' => null,
            'entries' => [
                ['id' => $newer->id, 'loggedAt' => '2027-01-06 14:30', 'log' => 'Compared the quotes.', 'userName' => $user->name],
                ['id' => $older->id, 'loggedAt' => '2027-01-05 09:00', 'log' => 'Asked for quotes.', 'userName' => 'Daan Bakker'],
            ],
        ]);
});

test('the user who delegated a focus item sees its log but may not add to it', function () {
    $creator = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $creator->id, 'user_id' => User::factory()->create()->id]);
    FocusLogEntry::factory()->for($focusItem)->create(['log' => 'Started on the draft.']);

    $this->actingAs($creator)
        ->getJson(route('focus-log-entries.index', $focusItem))
        ->assertOk()
        ->assertJsonPath('canLog', false)
        ->assertJsonPath('entries.0.log', 'Started on the draft.');

    $this->actingAs($creator)
        ->postJson(route('focus-log-entries.store', $focusItem), ['logged_at' => '2027-01-06 10:00', 'log' => 'Checked in.'])
        ->assertForbidden();

    expect(FocusLogEntry::count())->toBe(1);
});

test('someone who neither created nor was assigned a focus item cannot see or add to its log', function () {
    $focusItem = FocusItem::factory()->create();

    $this->actingAs(User::factory()->create())
        ->getJson(route('focus-log-entries.index', $focusItem))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->postJson(route('focus-log-entries.store', $focusItem), ['logged_at' => '2027-01-06 10:00', 'log' => 'Sneaked in.'])
        ->assertForbidden();

    expect(FocusLogEntry::count())->toBe(0);
});

test('guests are sent to the login page', function () {
    $focusItem = FocusItem::factory()->create();

    $this->get(route('focus-log-entries.index', $focusItem))->assertRedirect(route('login'));
    $this->post(route('focus-log-entries.store', $focusItem))->assertRedirect(route('login'));
});

test('the assigned user adds a log entry with its moment and text', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->postJson(route('focus-log-entries.store', $focusItem), [
            'logged_at' => '2027-01-06 10:30',
            'log' => 'Just spent 1 hour 30 minutes on: the budget draft.',
        ])
        ->assertCreated()
        ->assertJson([
            'loggedAt' => '2027-01-06 10:30',
            'log' => 'Just spent 1 hour 30 minutes on: the budget draft.',
            'userName' => $user->name,
        ]);

    $entry = FocusLogEntry::sole();

    expect($entry->focus_item_id)->toBe($focusItem->id)
        ->and($entry->user_id)->toBe($user->id)
        ->and($entry->logged_at->toDateTimeString())->toBe('2027-01-06 10:30:00')
        ->and($entry->log)->toBe('Just spent 1 hour 30 minutes on: the budget draft.');
});

test('a log entry needs a moment and a text', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->postJson(route('focus-log-entries.store', $focusItem), ['logged_at' => '', 'log' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'logged_at' => 'The moment field is required.',
            'log' => 'The log entry field is required.',
        ]);

    expect(FocusLogEntry::count())->toBe(0);
});

test('a log entry\'s moment must be a date and time', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->postJson(route('focus-log-entries.store', $focusItem), ['logged_at' => 'yesterday', 'log' => 'Done.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['logged_at' => 'The moment field must match the format Y-m-d H:i.']);
});

test('the planned minutes are the length of the user\'s latest time box for the focus item that has started', function () {
    $this->travelTo('2027-01-06 10:00:00'); // 11:00 in Amsterdam, the default time zone.
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $focusItem = FocusItem::factory()->create(['user_id' => $user->id]);
    $plan = fn (string $start, string $end) => $calendar->timeboxItems()->create([
        'focus_item_id' => $focusItem->id, 'title' => $focusItem->title, 'starts_at' => $start, 'ends_at' => $end,
    ]);
    $plan('2027-01-06 08:00:00', '2027-01-06 09:30:00');
    $plan('2027-01-06 10:45:00', '2027-01-06 11:15:00');
    $plan('2027-01-06 11:30:00', '2027-01-06 13:00:00');

    $this->actingAs($user)
        ->getJson(route('focus-log-entries.index', $focusItem))
        ->assertJsonPath('plannedMinutes', 30);
});

test('the planned minutes are the minutes worked when work on the time box was started, up to its end', function (string $now, int $minutes) {
    $this->travelTo($now); // UTC: the time box runs from 09:00 to 10:00 UTC in Amsterdam, the default time zone.
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['user_id' => $user->id]);
    TimeboxCalendar::factory()->for($user)->create()->timeboxItems()->create([
        'focus_item_id' => $focusItem->id, 'title' => $focusItem->title,
        'starts_at' => '2027-01-06 10:00:00', 'ends_at' => '2027-01-06 11:00:00',
        'started_at' => '2027-01-06 09:05:00', 'alarm_at' => '2027-01-06 09:55:00',
    ]);

    $this->actingAs($user)
        ->getJson(route('focus-log-entries.index', $focusItem))
        ->assertJsonPath('plannedMinutes', $minutes);
})->with([
    'while it runs' => ['2027-01-06 09:52:00', 47],
    'after it ended' => ['2027-01-06 10:20:00', 55],
]);
