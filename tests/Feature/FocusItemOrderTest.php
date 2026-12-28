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
use App\Models\FocusItemListPosition;
use App\Models\Group;
use App\Models\User;

/**
 * The ids of the user's focus item list, top to bottom, with each item's depth in the tree.
 *
 * @return list<array{0: int, 1: int}>
 */
function focusTree(User $user): array
{
    return collect(test()->actingAs($user)->get(route('calendar'))->inertiaProps('focusItems'))
        ->map(fn (array $item): array => [$item['id'], $item['depth']])
        ->all();
}

/**
 * Give the user's top-level focus items their list positions, in the given order.
 */
function listOrder(User $user, FocusItem ...$focusItems): void
{
    foreach ($focusItems as $index => $focusItem) {
        FocusItemListPosition::create(['user_id' => $user->id, 'focus_item_id' => $focusItem->id, 'position' => $index + 1]);
    }
}

test('a new sub item goes to the end of its parent\'s sub items', function () {
    $parent = FocusItem::factory()->create();
    $first = FocusItem::factory()->for($parent, 'parent')->create();
    $second = FocusItem::factory()->for($parent, 'parent')->create();
    $elsewhere = FocusItem::factory()->for(FocusItem::factory(), 'parent')->create();

    expect($first->position)->toBe(1)
        ->and($second->position)->toBe(2)
        ->and($elsewhere->position)->toBe(1);
});

test('a focus item given another parent in the dialog goes to the end of its sub items', function () {
    $user = User::factory()->create();
    $parent = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    FocusItem::factory()->for($parent, 'parent')->count(2)->create(['creating_user_id' => $user->id]);
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)->patch(route('focus-items.update', $focusItem), [
        'title' => $focusItem->title,
        'status' => 'open',
        'is_group' => false,
        'user_id' => $user->id,
        'parent_id' => $parent->id,
    ])->assertSessionHasNoErrors();

    expect($focusItem->refresh()->position)->toBe(3);
});

test('the list shows the user\'s assigned and created focus items as a tree, top-level items in the user\'s own order', function () {
    $user = User::factory()->create();
    $colleague = User::factory()->create();

    $website = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    $texts = FocusItem::factory()->for($website, 'parent')->create(['creating_user_id' => $user->id, 'user_id' => $colleague->id]);
    $logo = FocusItem::factory()->for($website, 'parent')->create(['creating_user_id' => $user->id]);
    $draft = FocusItem::factory()->for($texts, 'parent')->create(['creating_user_id' => $user->id]);
    // Detailed by the colleague: not the user's, so not in their list.
    FocusItem::factory()->for($texts, 'parent')->create(['creating_user_id' => $colleague->id]);
    $report = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    // Assigned to the user, under a parent they can't see: a top-level item in their list.
    $foreign = FocusItem::factory()->for(FocusItem::factory()->create(['creating_user_id' => $colleague->id]), 'parent')
        ->accepted()->create(['creating_user_id' => $colleague->id, 'user_id' => $user->id]);
    $new = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    FocusItem::factory()->create();

    listOrder($user, $report, $foreign, $website);
    // The colleague's order of their own list doesn't change the user's.
    listOrder($colleague, $website);

    expect(focusTree($user))->toBe([
        [$report->id, 0],
        [$foreign->id, 0],
        [$website->id, 0],
        [$texts->id, 1],
        [$draft->id, 2],
        [$logo->id, 1],
        [$new->id, 0],
    ]);
});

test('a focus item can be moved under another parent, behind a sibling, with its sub items', function () {
    $user = User::factory()->create();
    $old = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    [$a, $moved, $b] = FocusItem::factory()->for($old, 'parent')->count(3)->create(['creating_user_id' => $user->id])->all();
    $child = FocusItem::factory()->for($moved, 'parent')->create(['creating_user_id' => $user->id]);
    $new = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    [$x, $y] = FocusItem::factory()->for($new, 'parent')->count(2)->create(['creating_user_id' => $user->id])->all();

    $this->actingAs($user)
        ->from(route('calendar'))
        ->patch(route('focus-items.move', $moved), ['parent_id' => $new->id, 'after_id' => $x->id])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    expect($moved->refresh()->parent_id)->toBe($new->id)
        ->and([$x->refresh()->position, $moved->position, $y->refresh()->position])->toBe([1, 2, 3])
        ->and([$a->refresh()->position, $b->refresh()->position])->toBe([1, 2])
        ->and($child->refresh()->parent_id)->toBe($moved->id);
});

test('a focus item moved without an anchor goes first', function () {
    $user = User::factory()->create();
    $parent = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    [$a, $b] = FocusItem::factory()->for($parent, 'parent')->count(2)->create(['creating_user_id' => $user->id])->all();

    $this->actingAs($user)
        ->patch(route('focus-items.move', $b), ['parent_id' => $parent->id, 'after_id' => null])
        ->assertSessionHasNoErrors();

    expect([$b->refresh()->position, $a->refresh()->position])->toBe([1, 2]);
});

test('a focus item can be moved to the top level of the user\'s list, which only changes their own order', function () {
    $user = User::factory()->create();
    $colleague = User::factory()->create();
    Group::factory()->create()->members()->attach([$user->id, $colleague->id]);
    [$a, $b, $c] = FocusItem::factory()->count(3)->create(['creating_user_id' => $user->id])->all();
    $sub = FocusItem::factory()->for($a, 'parent')->create(['creating_user_id' => $user->id, 'user_id' => $colleague->id]);
    listOrder($user, $a, $b);
    listOrder($colleague, $sub);

    $this->actingAs($user)
        ->patch(route('focus-items.move', $sub), ['parent_id' => null, 'after_id' => $a->id])
        ->assertSessionHasNoErrors();

    expect($sub->refresh()->parent_id)->toBeNull()
        ->and(focusTree($user))->toBe([[$a->id, 0], [$sub->id, 0], [$b->id, 0], [$c->id, 0]])
        ->and(FocusItemListPosition::where('user_id', $colleague->id)->pluck('position', 'focus_item_id')->all())
        ->toBe([$sub->id => 1]);
});

test('reordering a focus item whose parent the user can\'t see keeps it under that parent', function () {
    $user = User::factory()->create();
    $colleague = User::factory()->create();
    $own = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    $parent = FocusItem::factory()->create(['creating_user_id' => $colleague->id]);
    $delegated = FocusItem::factory()->for($parent, 'parent')->accepted()->create(['creating_user_id' => $colleague->id, 'user_id' => $user->id]);

    $this->actingAs($user)
        ->patch(route('focus-items.move', $delegated), ['parent_id' => null, 'after_id' => $own->id])
        ->assertSessionHasNoErrors();

    expect($delegated->refresh()->parent_id)->toBe($parent->id)
        ->and(focusTree($user))->toBe([[$own->id, 0], [$delegated->id, 0]]);
});

test('top-level focus items can be reordered', function () {
    $user = User::factory()->create();
    [$a, $b, $c] = FocusItem::factory()->count(3)->create(['creating_user_id' => $user->id])->all();

    $this->actingAs($user)
        ->patch(route('focus-items.move', $a), ['parent_id' => null, 'after_id' => $c->id])
        ->assertSessionHasNoErrors();

    expect(focusTree($user))->toBe([[$b->id, 0], [$c->id, 0], [$a->id, 0]]);
});

test('a focus item cannot be moved under itself, its own sub items, someone else\'s item, or behind an item that isn\'t a sibling', function (Closure $makeTarget) {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    $sub = FocusItem::factory()->for($focusItem, 'parent')->create(['creating_user_id' => $user->id]);
    $other = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->patch(route('focus-items.move', $focusItem), $makeTarget($focusItem, $sub, $other))
        ->assertSessionHasErrors();

    expect($focusItem->refresh()->parent_id)->toBeNull();
})->with([
    'itself' => [fn (FocusItem $item) => ['parent_id' => $item->id, 'after_id' => null]],
    'its own sub item' => [fn (FocusItem $item, FocusItem $sub) => ['parent_id' => $sub->id, 'after_id' => null]],
    'someone else\'s item' => [fn () => ['parent_id' => FocusItem::factory()->create()->id, 'after_id' => null]],
    'an anchor under another parent' => [fn (FocusItem $item, FocusItem $sub, FocusItem $other) => ['parent_id' => $other->id, 'after_id' => $sub->id]],
    'itself as anchor' => [fn (FocusItem $item, FocusItem $sub, FocusItem $other) => ['parent_id' => null, 'after_id' => $item->id]],
    'someone else\'s anchor' => [fn () => ['parent_id' => null, 'after_id' => FocusItem::factory()->create()->id]],
]);

test('a user cannot move a focus item that isn\'t theirs', function () {
    $focusItem = FocusItem::factory()->create();

    $this->actingAs(User::factory()->create())
        ->patch(route('focus-items.move', $focusItem), ['parent_id' => null, 'after_id' => null])
        ->assertForbidden();
});

test('guests cannot move focus items', function () {
    $this->patch(route('focus-items.move', FocusItem::factory()->create()), ['parent_id' => null])
        ->assertRedirect(route('login'));
});
