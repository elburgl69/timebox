<?php

use App\Models\TodoItem;
use App\Models\TodoLogEntry;
use App\Models\User;

test('a log entry belongs to a todo item and the user who wrote it', function () {
    $todoItem = TodoItem::factory()->create();
    $user = User::factory()->create();

    $logEntry = TodoLogEntry::factory()->create([
        'todo_item_id' => $todoItem->id,
        'user_id' => $user->id,
        'logged_at' => '2027-01-10 09:15:00',
        'log' => 'Asked the supplier for a new delivery date.',
    ]);

    $logEntry->refresh();

    expect($logEntry->todoItem->is($todoItem))->toBeTrue()
        ->and($logEntry->user->is($user))->toBeTrue()
        ->and($logEntry->logged_at->toDateTimeString())->toBe('2027-01-10 09:15:00')
        ->and($logEntry->log)->toBe('Asked the supplier for a new delivery date.');
});

test('a todo item lists its log entries oldest first', function () {
    $todoItem = TodoItem::factory()->create();
    $later = TodoLogEntry::factory()->for($todoItem)->create(['logged_at' => '2027-01-11 10:00:00']);
    $earlier = TodoLogEntry::factory()->for($todoItem)->create(['logged_at' => '2027-01-10 10:00:00']);

    expect($todoItem->logEntries->pluck('id')->all())->toBe([$earlier->id, $later->id]);
});

test('deleting a todo item deletes its log entries', function () {
    $logEntry = TodoLogEntry::factory()->create();

    $logEntry->todoItem->delete();

    expect(TodoLogEntry::find($logEntry->id))->toBeNull();
});
