<?php

use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\TodoItem;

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

test('a timebox item can be planned for a todo item', function () {
    $todoItem = TodoItem::factory()->create();

    $timeboxItem = TimeboxItem::factory()->create(['todo_item_id' => $todoItem->id]);

    expect($timeboxItem->todoItem->is($todoItem))->toBeTrue()
        ->and($todoItem->timeboxItems->pluck('id')->all())->toBe([$timeboxItem->id]);
});

test('deleting a todo item keeps its timebox items but unlinks them', function () {
    $todoItem = TodoItem::factory()->create();
    $timeboxItem = TimeboxItem::factory()->create(['todo_item_id' => $todoItem->id]);

    $todoItem->delete();

    expect($timeboxItem->refresh()->todo_item_id)->toBeNull();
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
