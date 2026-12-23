<?php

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
