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
use App\Models\User;

test('a log entry belongs to a focus item and the user who wrote it', function () {
    $focusItem = FocusItem::factory()->create();
    $user = User::factory()->create();

    $logEntry = FocusLogEntry::factory()->create([
        'focus_item_id' => $focusItem->id,
        'user_id' => $user->id,
        'logged_at' => '2027-01-10 09:15:00',
        'log' => 'Asked the supplier for a new delivery date.',
    ]);

    $logEntry->refresh();

    expect($logEntry->focusItem->is($focusItem))->toBeTrue()
        ->and($logEntry->user->is($user))->toBeTrue()
        ->and($logEntry->logged_at->toDateTimeString())->toBe('2027-01-10 09:15:00')
        ->and($logEntry->log)->toBe('Asked the supplier for a new delivery date.');
});

test('a focus item lists its log entries oldest first', function () {
    $focusItem = FocusItem::factory()->create();
    $later = FocusLogEntry::factory()->for($focusItem)->create(['logged_at' => '2027-01-11 10:00:00']);
    $earlier = FocusLogEntry::factory()->for($focusItem)->create(['logged_at' => '2027-01-10 10:00:00']);

    expect($focusItem->logEntries->pluck('id')->all())->toBe([$earlier->id, $later->id]);
});

test('deleting a focus item deletes its log entries', function () {
    $logEntry = FocusLogEntry::factory()->create();

    $logEntry->focusItem->delete();

    expect(FocusLogEntry::find($logEntry->id))->toBeNull();
});
