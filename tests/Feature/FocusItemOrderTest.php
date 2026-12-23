<?php

use App\Models\FocusItem;
use App\Models\Group;
use App\Models\User;

test('a new focus item goes to the end of its assignee\'s list', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    FocusItem::factory()->create(['creating_user_id' => $user->id, 'display_order' => 4]);
    FocusItem::factory()->create(['creating_user_id' => $other->id, 'display_order' => 9]);

    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    $first = FocusItem::factory()->create(['creating_user_id' => User::factory()->create()->id]);

    expect($focusItem->display_order)->toBe(5)
        ->and($first->display_order)->toBe(1);
});

test('a focus item assigned to another user goes to the end of their list', function () {
    $user = User::factory()->create();
    $colleague = User::factory()->create();
    Group::factory()->create()->members()->attach([$user->id, $colleague->id]);
    FocusItem::factory()->count(3)->create(['creating_user_id' => $colleague->id]);
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)->patch(route('focus-items.update', $focusItem), [
        'title' => $focusItem->title,
        'status' => 'open',
        'is_group' => false,
        'user_id' => $colleague->id,
    ])->assertSessionHasNoErrors();

    expect($focusItem->refresh()->display_order)->toBe(4);
});

test('a user can reorder their focus item list, which numbers it from 1', function () {
    $user = User::factory()->create();
    [$a, $b, $c] = FocusItem::factory()->count(3)->create(['creating_user_id' => $user->id])->all();

    $this->actingAs($user)
        ->from(route('calendar'))
        ->put(route('focus-items.reorder'), ['ids' => [$c->id, $a->id, $b->id]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    expect($c->refresh()->display_order)->toBe(1)
        ->and($a->refresh()->display_order)->toBe(2)
        ->and($b->refresh()->display_order)->toBe(3);
});

test('a user can only reorder their own focus items, each once', function (Closure $makeIds) {
    $user = User::factory()->create();
    $own = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->put(route('focus-items.reorder'), ['ids' => $makeIds($own)])
        ->assertSessionHasErrors();

    expect($own->refresh()->display_order)->toBe(1);
})->with([
    'another user\'s focus item' => [fn (FocusItem $own) => [FocusItem::factory()->create()->id, $own->id]],
    'a focus item twice' => [fn (FocusItem $own) => [$own->id, $own->id]],
    'no list' => [fn (FocusItem $own) => []],
]);

test('guests cannot reorder focus items', function () {
    $this->put(route('focus-items.reorder'), ['ids' => [1]])->assertRedirect(route('login'));
});
