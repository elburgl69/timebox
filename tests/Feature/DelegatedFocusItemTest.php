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
use App\Models\FocusLogEntry;
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A focus item created by one user and delegated to another, waiting for their answer.
 *
 * @param  array<string, mixed>  $attributes
 */
function delegatedFocusItem(User $creator, User $assignee, array $attributes = []): FocusItem
{
    return FocusItem::factory()->create(['creating_user_id' => $creator->id, 'user_id' => $assignee->id, ...$attributes]);
}

test('a focus item delegated to someone waits for their answer: it is not in their list yet, but its creator sees it awaiting acceptance', function () {
    $creator = User::factory()->create(['name' => 'Leo']);
    $assignee = User::factory()->create(['name' => 'Anna']);
    $focusItem = delegatedFocusItem($creator, $assignee, ['title' => 'Write the newsletter']);

    expect($focusItem->refresh()->isPending())->toBeTrue();

    $this->actingAs($assignee)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('focusItems', [])
            ->where('auth.pendingFocusItemCount', 1),
        );

    $this->actingAs($creator)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('focusItems.0.id', $focusItem->id)
            ->where('focusItems.0.isAwaitingAcceptance', true)
            ->where('focusItems.0.canGiveBack', false)
            ->where('auth.pendingFocusItemCount', 0),
        );
});

test('the assignee gets the focus items waiting for their answer as JSON, oldest first', function () {
    $creator = User::factory()->create(['name' => 'Leo']);
    $assignee = User::factory()->create();
    $parent = FocusItem::factory()->create(['creating_user_id' => $creator->id, 'title' => 'Website']);
    $older = delegatedFocusItem($creator, $assignee, ['title' => 'Texts', 'description' => 'For the home page', 'parent_id' => $parent->id, 'due_at' => '2027-01-08 12:00:00', 'created_at' => now()->subDay()]);
    $newer = delegatedFocusItem($creator, $assignee, ['title' => 'Photos', 'description' => null]);
    delegatedFocusItem($creator, $assignee, ['accepted_at' => now()]);
    delegatedFocusItem($creator, User::factory()->create());
    FocusItem::factory()->create(['creating_user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->getJson(route('delegated-focus-items.index'))
        ->assertOk()
        ->assertExactJson([
            ['id' => $older->id, 'title' => 'Texts', 'description' => 'For the home page', 'dueAt' => '2027-01-08 12:00', 'parentTitle' => 'Website', 'creatorName' => 'Leo'],
            ['id' => $newer->id, 'title' => 'Photos', 'description' => null, 'dueAt' => null, 'parentTitle' => null, 'creatorName' => 'Leo'],
        ]);
});

test('accepting a delegated focus item puts it in the assignee\'s list', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $focusItem = delegatedFocusItem($creator, $assignee);

    $this->actingAs($assignee)
        ->post(route('focus-items.accept', $focusItem))
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', 'Focus item accepted.');

    expect($focusItem->refresh()->isPending())->toBeFalse()
        ->and($focusItem->accepted_at)->not->toBeNull();

    $this->actingAs($assignee)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('focusItems.0.id', $focusItem->id)
            ->where('focusItems.0.canGiveBack', true)
            ->where('auth.pendingFocusItemCount', 0),
        );
});

test('only the assignee can accept a focus item, and only while it waits for an answer', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $focusItem = delegatedFocusItem($creator, $assignee);

    $this->actingAs($creator)->post(route('focus-items.accept', $focusItem))->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('focus-items.accept', $focusItem))->assertForbidden();

    $ownItem = FocusItem::factory()->create(['creating_user_id' => $assignee->id]);
    $this->actingAs($assignee)->post(route('focus-items.accept', $ownItem))->assertForbidden();

    expect($focusItem->refresh()->accepted_at)->toBeNull();
});

test('declining a delegated focus item sends it back to its creator, with the reason in its log', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create(['name' => 'Anna']);
    $focusItem = delegatedFocusItem($creator, $assignee);

    $this->actingAs($assignee)
        ->post(route('focus-items.decline', $focusItem), ['reason' => 'No time this month.'])
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', 'Focus item declined.');

    $focusItem->refresh();
    expect($focusItem->user_id)->toBe($creator->id)
        ->and($focusItem->declined_by_id)->toBe($assignee->id)
        ->and($focusItem->isPending())->toBeFalse()
        ->and($focusItem->logEntries()->sole())
        ->user_id->toBe($assignee->id)
        ->log->toBe('Declined this focus item: No time this month.');

    $this->actingAs($creator)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('focusItems.0.id', $focusItem->id)
            ->where('focusItems.0.isAssignedToMe', true)
            ->where('focusItems.0.declinedByName', 'Anna'),
        );
});

test('a delegated focus item can be declined without a reason', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $focusItem = delegatedFocusItem($creator, $assignee);

    $this->actingAs($assignee)
        ->post(route('focus-items.decline', $focusItem))
        ->assertRedirect();

    expect($focusItem->refresh()->user_id)->toBe($creator->id)
        ->and($focusItem->logEntries()->sole()->log)->toBe('Declined this focus item.');
});

test('giving back an accepted focus item deletes the time boxes the assignee planned for it, not the creator\'s', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $focusItem = delegatedFocusItem($creator, $assignee, ['accepted_at' => now()]);
    $assigneeTimebox = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($assignee))->create(['focus_item_id' => $focusItem->id]);
    $creatorTimebox = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($creator))->create(['focus_item_id' => $focusItem->id]);
    $assignee->focusItemListPositions()->create(['focus_item_id' => $focusItem->id, 'position' => 1]);

    $this->actingAs($assignee)
        ->post(route('focus-items.decline', $focusItem), ['reason' => 'Someone else knows more about it.'])
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', 'Focus item given back.');

    expect(TimeboxItem::find($assigneeTimebox->id))->toBeNull()
        ->and(TimeboxItem::find($creatorTimebox->id))->not->toBeNull()
        ->and($assignee->focusItemListPositions()->count())->toBe(0)
        ->and($focusItem->refresh()->user_id)->toBe($creator->id)
        ->and($focusItem->logEntries()->sole()->log)->toBe('Gave this focus item back: Someone else knows more about it.');
});

test('neither the creator of a focus item assigned to themselves nor an unrelated user can decline it', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $ownItem = FocusItem::factory()->create(['creating_user_id' => $creator->id]);
    $delegated = delegatedFocusItem($creator, $assignee);

    $this->actingAs($creator)->post(route('focus-items.decline', $ownItem))->assertForbidden();
    $this->actingAs($creator)->post(route('focus-items.decline', $delegated))->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('focus-items.decline', $delegated))->assertForbidden();

    expect($delegated->refresh()->user_id)->toBe($assignee->id)
        ->and(FocusLogEntry::count())->toBe(0);
});

test('passing an accepted focus item on to someone else makes it wait for their answer', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $focusItem = delegatedFocusItem($creator, $assignee, ['accepted_at' => now()]);

    $focusItem->update(['user_id' => User::factory()->create()->id]);

    expect($focusItem->refresh()->isPending())->toBeTrue();
});

test('the declined marker goes when the creator assigns the focus item again, or closes it', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $reassigned = delegatedFocusItem($creator, $assignee);
    $closed = delegatedFocusItem($creator, $assignee);

    foreach ([$reassigned, $closed] as $focusItem) {
        $this->actingAs($assignee)->post(route('focus-items.decline', $focusItem));
    }

    $reassigned->refresh()->update(['user_id' => $assignee->id]);
    $closed->refresh()->update(['status' => FocusStatus::Closed]);

    expect($reassigned->refresh()->declined_by_id)->toBeNull()
        ->and($reassigned->isPending())->toBeTrue()
        ->and($closed->refresh()->declined_by_id)->toBeNull();
});

test('guests cannot see, accept or decline delegated focus items', function () {
    $focusItem = FocusItem::factory()->create();

    $this->getJson(route('delegated-focus-items.index'))->assertUnauthorized();
    $this->post(route('focus-items.accept', $focusItem))->assertRedirect(route('login'));
    $this->post(route('focus-items.decline', $focusItem))->assertRedirect(route('login'));
});
