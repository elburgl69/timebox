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
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;

test('a timebox item belongs to a calendar and stores its time block', function () {
    $calendar = TimeboxCalendar::factory()->create();

    $timeboxItem = TimeboxItem::factory()->for($calendar)->create([
        'title' => 'Write the quarterly report',
        'description' => 'First draft only.',
        'starts_at' => '2027-01-12 09:00:00',
        'ends_at' => '2027-01-12 10:30:00',
    ]);

    $timeboxItem->refresh();

    expect($timeboxItem->timeboxCalendar->is($calendar))->toBeTrue()
        ->and($calendar->timeboxItems->pluck('id')->all())->toBe([$timeboxItem->id])
        ->and($timeboxItem->title)->toBe('Write the quarterly report')
        ->and($timeboxItem->description)->toBe('First draft only.')
        ->and($timeboxItem->starts_at->toDateTimeString())->toBe('2027-01-12 09:00:00')
        ->and($timeboxItem->ends_at->toDateTimeString())->toBe('2027-01-12 10:30:00');
});

test('a timebox item can be planned for a focus item', function () {
    $focusItem = FocusItem::factory()->create();

    $timeboxItem = TimeboxItem::factory()->create(['focus_item_id' => $focusItem->id]);

    expect($timeboxItem->focusItem->is($focusItem))->toBeTrue()
        ->and($focusItem->timeboxItems->pluck('id')->all())->toBe([$timeboxItem->id]);
});

test('deleting a focus item keeps its timebox items but unlinks them', function () {
    $focusItem = FocusItem::factory()->create();
    $timeboxItem = TimeboxItem::factory()->create(['focus_item_id' => $focusItem->id]);

    $focusItem->delete();

    expect($timeboxItem->refresh()->focus_item_id)->toBeNull();
});

test('deleting a calendar deletes its timebox items', function () {
    $timeboxItem = TimeboxItem::factory()->create();

    $timeboxItem->timeboxCalendar->delete();

    expect(TimeboxItem::find($timeboxItem->id))->toBeNull();
});

test('a timebox item must end after it starts', function (string $endsAt) {
    TimeboxItem::factory()->create([
        'starts_at' => '2027-01-12 09:00:00',
        'ends_at' => $endsAt,
    ]);
})->with([
    'ends before it starts' => '2027-01-12 08:00:00',
    'ends when it starts' => '2027-01-12 09:00:00',
])->throws(InvalidArgumentException::class);
