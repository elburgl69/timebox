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
use App\Models\Group;
use App\Models\Organisation;
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;

/**
 * Valid input for creating or editing a focus item, with some fields changed.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function focusItemInput(array $overrides = []): array
{
    return [
        'title' => 'Write report',
        'description' => 'Quarterly numbers',
        'due_at' => '2027-01-15 17:00',
        'status' => FocusStatus::Open->value,
        'parent_id' => null,
        ...$overrides,
    ];
}

test('guests cannot create focus items', function () {
    $this->post(route('focus-items.store'), focusItemInput())->assertRedirect(route('login'));

    expect(FocusItem::count())->toBe(0);
});

test('a selected block in the calendar creates a focus item with a time box for it', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $parent = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->post(route('focus-items.store'), focusItemInput([
            'user_id' => $user->id,
            'parent_id' => $parent->id,
            'status' => FocusStatus::OnHold->value,
            'starts_at' => '2027-01-06T09:00:00',
            'ends_at' => '2027-01-06T10:30:00',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Focus item created.']);

    $focusItem = FocusItem::query()->where('title', 'Write report')->sole();

    expect($focusItem->creating_user_id)->toBe($user->id)
        ->and($focusItem->user_id)->toBe($user->id)
        ->and($focusItem->parent_id)->toBe($parent->id)
        ->and($focusItem->description)->toBe('Quarterly numbers')
        ->and($focusItem->status)->toBe(FocusStatus::OnHold)
        ->and($focusItem->due_at?->format('Y-m-d H:i'))->toBe('2027-01-15 17:00');

    $timeboxItem = TimeboxItem::sole();

    expect($timeboxItem->timebox_calendar_id)->toBe($calendar->id)
        ->and($timeboxItem->focus_item_id)->toBe($focusItem->id)
        ->and($timeboxItem->title)->toBe('Write report')
        ->and($timeboxItem->starts_at->format('Y-m-d H:i'))->toBe('2027-01-06 09:00')
        ->and($timeboxItem->ends_at->format('Y-m-d H:i'))->toBe('2027-01-06 10:30');
});

test('the optional fields of a focus item may be left empty', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('focus-items.store'), focusItemInput([
            'user_id' => $user->id,
            'description' => null,
            'due_at' => null,
        ]))
        ->assertSessionHasNoErrors();

    $focusItem = FocusItem::sole();

    expect($focusItem->description)->toBeNull()
        ->and($focusItem->due_at)->toBeNull()
        ->and(TimeboxItem::count())->toBe(0);
});

test('a time box without a focus item can get a new one', function () {
    $user = User::factory()->create();
    $timeboxItem = TimeboxItem::factory()
        ->for(TimeboxCalendar::factory()->for($user))
        ->create(['title' => 'Old title', 'focus_item_id' => null]);

    $this->actingAs($user)
        ->post(route('focus-items.store'), focusItemInput([
            'user_id' => $user->id,
            'timebox_item_id' => $timeboxItem->id,
        ]))
        ->assertSessionHasNoErrors();

    $focusItem = FocusItem::sole();

    expect($timeboxItem->refresh()->focus_item_id)->toBe($focusItem->id)
        ->and($timeboxItem->title)->toBe('Write report')
        ->and(TimeboxItem::count())->toBe(1);
});

test('a new focus item can only be linked to the user\'s own time box without a focus item', function (Closure $makeTimeboxItem) {
    $user = User::factory()->create();
    $timeboxItem = $makeTimeboxItem($user);

    $this->actingAs($user)
        ->post(route('focus-items.store'), focusItemInput([
            'user_id' => $user->id,
            'timebox_item_id' => $timeboxItem->id,
        ]))
        ->assertSessionHasErrors('timebox_item_id');

    expect(FocusItem::query()->where('title', 'Write report')->exists())->toBeFalse();
})->with([
    'another user\'s time box' => [fn (User $user) => TimeboxItem::factory()->create(['focus_item_id' => null])],
    'a time box with a focus item' => [fn (User $user) => TimeboxItem::factory()
        ->for(TimeboxCalendar::factory()->for($user))
        ->create(['focus_item_id' => FocusItem::factory()->create(['creating_user_id' => $user->id])->id])],
]);

test('a focus item can be assigned to a member of the user\'s group or organisation', function (Closure $makeColleague) {
    $user = User::factory()->create();
    $colleague = $makeColleague($user);

    $this->actingAs($user)
        ->post(route('focus-items.store'), focusItemInput(['user_id' => $colleague->id]))
        ->assertSessionHasNoErrors();

    $focusItem = FocusItem::sole();

    expect($focusItem->user_id)->toBe($colleague->id)
        ->and($focusItem->creating_user_id)->toBe($user->id);
})->with([
    'group member' => [function (User $user) {
        $colleague = User::factory()->create();
        Group::factory()->create()->members()->attach([$user->id, $colleague->id]);

        return $colleague;
    }],
    'organisation member' => [function (User $user) {
        $colleague = User::factory()->create();
        Organisation::factory()->create()->members()->attach([$user->id, $colleague->id]);

        return $colleague;
    }],
]);

test('a focus item cannot be assigned to a user outside the user\'s groups and organisations', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    Group::factory()->create()->members()->attach($stranger);

    $this->actingAs($user)
        ->post(route('focus-items.store'), focusItemInput(['user_id' => $stranger->id]))
        ->assertSessionHasErrors('user_id');

    expect(FocusItem::count())->toBe(0);
});

test('a new focus item is validated', function (array $input, string $field) {
    $user = User::factory()->create();
    $input = array_map(fn (mixed $value): mixed => $value instanceof Closure ? $value() : $value, $input);

    $this->actingAs($user)
        ->post(route('focus-items.store'), focusItemInput(['user_id' => $user->id, ...$input]))
        ->assertSessionHasErrors($field);

    expect(FocusItem::query()->where('title', 'Write report')->exists())->toBeFalse();
})->with([
    'missing title' => [['title' => ''], 'title'],
    'title over 80 characters' => [['title' => str_repeat('a', 81)], 'title'],
    'unknown status' => [['status' => 'done'], 'status'],
    'due date in another format' => [['due_at' => '15-01-2027'], 'due_at'],
    'time box ending before it starts' => [['starts_at' => '2027-01-06T10:00:00', 'ends_at' => '2027-01-06T09:00:00'], 'ends_at'],
    'another user\'s parent' => [['parent_id' => fn () => FocusItem::factory()->create()->id], 'parent_id'],
]);

test('editing a focus item saves its fields and renames the time boxes planned for it', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Draft']);
    $timeboxItem = TimeboxItem::factory()->for($calendar)->create(['focus_item_id' => $focusItem->id, 'title' => 'Draft']);
    $parent = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->patch(route('focus-items.update', $focusItem), focusItemInput([
            'user_id' => $user->id,
            'parent_id' => $parent->id,
            'status' => FocusStatus::Closed->value,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Focus item saved.']);

    $focusItem->refresh();

    expect($focusItem->title)->toBe('Write report')
        ->and($focusItem->status)->toBe(FocusStatus::Closed)
        ->and($focusItem->parent_id)->toBe($parent->id)
        ->and($focusItem->due_at?->format('Y-m-d H:i'))->toBe('2027-01-15 17:00')
        ->and($timeboxItem->refresh()->title)->toBe('Write report');
});

test('the user a focus item is assigned to may edit it too', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    Group::factory()->create()->members()->attach([$creator->id, $assignee->id]);
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $creator->id, 'user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->patch(route('focus-items.update', $focusItem), focusItemInput(['user_id' => $creator->id]))
        ->assertSessionHasNoErrors();

    expect($focusItem->refresh()->user_id)->toBe($creator->id);
});

test('the user a delegated sub item is assigned to can save it under its parent, which they cannot see', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    Group::factory()->create()->members()->attach([$creator->id, $assignee->id]);
    $parent = FocusItem::factory()->create(['creating_user_id' => $creator->id]);
    $focusItem = FocusItem::factory()->for($parent, 'parent')->accepted()->create([
        'creating_user_id' => $creator->id,
        'user_id' => $assignee->id,
    ]);

    $this->actingAs($assignee)
        ->patch(route('focus-items.update', $focusItem), focusItemInput([
            'user_id' => $assignee->id,
            'parent_id' => $parent->id,
        ]))
        ->assertSessionHasNoErrors();

    expect($focusItem->refresh()->title)->toBe('Write report')
        ->and($focusItem->parent_id)->toBe($parent->id);
});

test('the user a focus item is assigned to cannot put it under another focus item they cannot see', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    Group::factory()->create()->members()->attach([$creator->id, $assignee->id]);
    $focusItem = FocusItem::factory()->accepted()->create(['creating_user_id' => $creator->id, 'user_id' => $assignee->id]);
    $hidden = FocusItem::factory()->create(['creating_user_id' => $creator->id]);

    $this->actingAs($assignee)
        ->patch(route('focus-items.update', $focusItem), focusItemInput([
            'user_id' => $assignee->id,
            'parent_id' => $hidden->id,
        ]))
        ->assertSessionHasErrors('parent_id');

    expect($focusItem->refresh()->parent_id)->toBeNull();
});

test('a focus item keeps its assignee when saved, also one the user can no longer assign to', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $group = Group::factory()->create();
    $group->members()->attach([$creator->id, $assignee->id]);
    $focusItem = FocusItem::factory()->accepted()->create(['creating_user_id' => $creator->id, 'user_id' => $assignee->id]);
    $group->members()->detach($assignee->id);

    $this->actingAs($creator)
        ->patch(route('focus-items.update', $focusItem), focusItemInput(['user_id' => $assignee->id]))
        ->assertSessionHasNoErrors();

    expect($focusItem->refresh()->title)->toBe('Write report')
        ->and($focusItem->user_id)->toBe($assignee->id)
        ->and($focusItem->isPending())->toBeFalse();
});

test('an edited focus item cannot be reassigned to a user outside the user\'s groups and organisations', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->patch(route('focus-items.update', $focusItem), focusItemInput(['user_id' => $stranger->id]))
        ->assertSessionHasErrors('user_id');

    expect($focusItem->refresh()->user_id)->toBe($user->id);
});

test('reassigning a focus item deletes the previous assignee\'s time boxes for it, as declining does', function () {
    $creator = User::factory()->create();
    $previous = User::factory()->create();
    $next = User::factory()->create();
    Group::factory()->create()->members()->attach([$creator->id, $previous->id, $next->id]);
    $focusItem = FocusItem::factory()->accepted()->create(['creating_user_id' => $creator->id, 'user_id' => $previous->id]);
    $previousCalendar = TimeboxCalendar::factory()->for($previous)->create();
    $planned = TimeboxItem::factory()->for($previousCalendar)->create(['focus_item_id' => $focusItem->id]);
    $otherWork = TimeboxItem::factory()->for($previousCalendar)->create([
        'focus_item_id' => FocusItem::factory()->create(['creating_user_id' => $previous->id])->id,
    ]);
    $creatorsOwn = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($creator))->create(['focus_item_id' => $focusItem->id]);

    $this->actingAs($creator)
        ->patch(route('focus-items.update', $focusItem), focusItemInput(['user_id' => $next->id]))
        ->assertSessionHasNoErrors();

    expect($focusItem->refresh()->user_id)->toBe($next->id)
        ->and(TimeboxItem::find($planned->id))->toBeNull()
        ->and(TimeboxItem::find($otherWork->id))->not->toBeNull()
        ->and(TimeboxItem::find($creatorsOwn->id))->not->toBeNull();
});

test('delegating a focus item keeps its creator\'s time boxes for it', function () {
    $creator = User::factory()->create();
    $colleague = User::factory()->create();
    Group::factory()->create()->members()->attach([$creator->id, $colleague->id]);
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $creator->id]);
    $timeboxItem = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($creator))->create(['focus_item_id' => $focusItem->id]);

    $this->actingAs($creator)
        ->patch(route('focus-items.update', $focusItem), focusItemInput(['user_id' => $colleague->id]))
        ->assertSessionHasNoErrors();

    expect($focusItem->refresh()->user_id)->toBe($colleague->id)
        ->and(TimeboxItem::find($timeboxItem->id))->not->toBeNull();
});

test('other users cannot edit a focus item', function () {
    $focusItem = FocusItem::factory()->create(['title' => 'Draft']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('focus-items.update', $focusItem), focusItemInput(['user_id' => $user->id]))
        ->assertForbidden();

    expect($focusItem->refresh()->title)->toBe('Draft');
});

test('a focus item cannot become its own parent or a sub item of its sub items', function (Closure $makeParent) {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->patch(route('focus-items.update', $focusItem), focusItemInput([
            'user_id' => $user->id,
            'parent_id' => $makeParent($focusItem)->id,
        ]))
        ->assertSessionHasErrors('parent_id');

    expect($focusItem->refresh()->parent_id)->toBeNull();
})->with([
    'itself' => [fn (FocusItem $focusItem) => $focusItem],
    'a sub item of a sub item' => [function (FocusItem $focusItem) {
        $child = FocusItem::factory()->for($focusItem, 'parent')->create(['creating_user_id' => $focusItem->creating_user_id]);

        return FocusItem::factory()->for($child, 'parent')->create(['creating_user_id' => $focusItem->creating_user_id]);
    }],
]);

test('ticking a focus item closes it, and unticking opens it again', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'status' => FocusStatus::OnHold]);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->patch(route('focus-items.status', $focusItem), ['closed' => true])
        ->assertRedirect(route('calendar'));

    expect($focusItem->refresh()->status)->toBe(FocusStatus::Closed);

    $this->actingAs($user)->patch(route('focus-items.status', $focusItem), ['closed' => false]);

    expect($focusItem->refresh()->status)->toBe(FocusStatus::Open);
});

test('the user a focus item is assigned to may tick it too, other users may not', function () {
    $assignee = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['user_id' => $assignee->id]);

    $this->actingAs(User::factory()->create())
        ->patch(route('focus-items.status', $focusItem), ['closed' => true])
        ->assertForbidden();

    $this->actingAs($assignee)->patch(route('focus-items.status', $focusItem), ['closed' => true]);

    expect($focusItem->refresh()->status)->toBe(FocusStatus::Closed);
});

test('ticking needs to say whether the focus item is closed', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->patch(route('focus-items.status', $focusItem), ['closed' => 'maybe'])
        ->assertSessionHasErrors('closed');
});

test('deleting a focus item deletes its sub items and the time boxes planned for them', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    $subItem = FocusItem::factory()->for($focusItem, 'parent')->create(['creating_user_id' => $user->id]);
    $subSubItem = FocusItem::factory()->for($subItem, 'parent')->create(['creating_user_id' => $user->id]);
    $other = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    TimeboxItem::factory()->for($calendar)->create(['focus_item_id' => $focusItem->id]);
    TimeboxItem::factory()->for($calendar)->create(['focus_item_id' => $subSubItem->id]);
    $otherTimebox = TimeboxItem::factory()->for($calendar)->create(['focus_item_id' => $other->id]);
    $looseTimebox = TimeboxItem::factory()->for($calendar)->create(['focus_item_id' => null]);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->delete(route('focus-items.destroy', $focusItem))
        ->assertRedirect(route('calendar'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Focus item deleted.']);

    expect(FocusItem::pluck('id')->all())->toBe([$other->id])
        ->and(TimeboxItem::pluck('id')->sort()->values()->all())->toBe([$otherTimebox->id, $looseTimebox->id]);
});

test('only the user who created a focus item may delete it', function () {
    $assignee = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->delete(route('focus-items.destroy', $focusItem))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->delete(route('focus-items.destroy', $focusItem))
        ->assertForbidden();

    expect($focusItem->exists())->toBeTrue()
        ->and(FocusItem::whereKey($focusItem->id)->exists())->toBeTrue();
});

test('guests cannot tick or delete focus items', function () {
    $focusItem = FocusItem::factory()->create();

    $this->patch(route('focus-items.status', $focusItem), ['closed' => true])->assertRedirect(route('login'));
    $this->delete(route('focus-items.destroy', $focusItem))->assertRedirect(route('login'));

    expect($focusItem->refresh()->status)->toBe(FocusStatus::Open);
});
