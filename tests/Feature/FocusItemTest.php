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

use App\Enums\FocusStatus;
use App\Models\FocusItem;
use App\Models\User;

test('a focus item belongs to its creator and the user it is assigned to', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();

    $focusItem = FocusItem::factory()->create([
        'creating_user_id' => $creator->id,
        'user_id' => $assignee->id,
    ]);

    expect($focusItem->creator->is($creator))->toBeTrue()
        ->and($focusItem->user->is($assignee))->toBeTrue();
});

test('a new focus item is open, not a group item and has no parent', function () {
    $focusItem = FocusItem::factory()->create();

    $focusItem->refresh();

    expect($focusItem->status)->toBe(FocusStatus::Open)
        ->and($focusItem->is_group)->toBeFalse()
        ->and($focusItem->parent_id)->toBeNull();
});

test('a focus item can have sub items', function () {
    $parent = FocusItem::factory()->create();
    $child = FocusItem::factory()->create(['parent_id' => $parent->id]);

    expect($child->parent->is($parent))->toBeTrue()
        ->and($parent->children->pluck('id')->all())->toBe([$child->id]);
});

test('deleting a focus item deletes its sub items', function () {
    $parent = FocusItem::factory()->create();
    $child = FocusItem::factory()->create(['parent_id' => $parent->id]);

    $parent->delete();

    expect(FocusItem::find($child->id))->toBeNull();
});

test('a focus item stores every status from the requirements', function (FocusStatus $status) {
    $focusItem = FocusItem::factory()->create(['status' => $status]);

    expect($focusItem->refresh()->status)->toBe($status);
})->with(FocusStatus::cases());

test('a focus item stores its description and due date', function () {
    $focusItem = FocusItem::factory()->create([
        'description' => 'Call the supplier about the delivery.',
        'due_at' => '2027-01-15 14:30:00',
    ]);

    $focusItem->refresh();

    expect($focusItem->description)->toBe('Call the supplier about the delivery.')
        ->and($focusItem->due_at->toDateTimeString())->toBe('2027-01-15 14:30:00');
});
