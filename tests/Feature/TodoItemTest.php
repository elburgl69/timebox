<?php

use App\Enums\TodoStatus;
use App\Models\TodoItem;
use App\Models\User;

test('a todo item belongs to its creator and the user it is assigned to', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();

    $todoItem = TodoItem::factory()->create([
        'creating_user_id' => $creator->id,
        'user_id' => $assignee->id,
    ]);

    expect($todoItem->creator->is($creator))->toBeTrue()
        ->and($todoItem->user->is($assignee))->toBeTrue();
});

test('a new todo item is open, not a group item and has no parent', function () {
    $todoItem = TodoItem::factory()->create();

    $todoItem->refresh();

    expect($todoItem->status)->toBe(TodoStatus::Open)
        ->and($todoItem->is_group)->toBeFalse()
        ->and($todoItem->parent_id)->toBeNull();
});

test('a todo item can have sub items', function () {
    $parent = TodoItem::factory()->create();
    $child = TodoItem::factory()->create(['parent_id' => $parent->id]);

    expect($child->parent->is($parent))->toBeTrue()
        ->and($parent->children->pluck('id')->all())->toBe([$child->id]);
});

test('deleting a todo item deletes its sub items', function () {
    $parent = TodoItem::factory()->create();
    $child = TodoItem::factory()->create(['parent_id' => $parent->id]);

    $parent->delete();

    expect(TodoItem::find($child->id))->toBeNull();
});

test('a todo item stores every status from the requirements', function (TodoStatus $status) {
    $todoItem = TodoItem::factory()->create(['status' => $status]);

    expect($todoItem->refresh()->status)->toBe($status);
})->with(TodoStatus::cases());

test('a todo item stores its description and due date', function () {
    $todoItem = TodoItem::factory()->create([
        'description' => 'Call the supplier about the delivery.',
        'due_at' => '2027-01-15 14:30:00',
    ]);

    $todoItem->refresh();

    expect($todoItem->description)->toBe('Call the supplier about the delivery.')
        ->and($todoItem->due_at->toDateTimeString())->toBe('2027-01-15 14:30:00');
});
