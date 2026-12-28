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
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;

test('dropping a focus item on the calendar plans a time box for it in the user\'s calendar', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Write report']);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->post(route('timebox-items.store'), [
            'focus_item_id' => $focusItem->id,
            'starts_at' => '2027-01-06T09:00:00',
            'ends_at' => '2027-01-06T09:30:00',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    $item = TimeboxItem::sole();

    expect($item->timebox_calendar_id)->toBe($calendar->id)
        ->and($item->focus_item_id)->toBe($focusItem->id)
        ->and($item->title)->toBe('Write report')
        ->and($item->starts_at->format('Y-m-d H:i'))->toBe('2027-01-06 09:00')
        ->and($item->ends_at->format('Y-m-d H:i'))->toBe('2027-01-06 09:30');
});

test('a user without a calendar gets one when planning their first time box', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)->post(route('timebox-items.store'), [
        'focus_item_id' => $focusItem->id,
        'starts_at' => '2027-01-06T09:00:00',
        'ends_at' => '2027-01-06T09:30:00',
    ])->assertSessionHasNoErrors();

    expect($user->timeboxItems()->count())->toBe(1);
});

test('a time box cannot be planned for a focus item the user may not plan', function (Closure $makeFocusItem) {
    $user = User::factory()->create();
    $focusItem = $makeFocusItem($user);

    $this->actingAs($user)->post(route('timebox-items.store'), [
        'focus_item_id' => $focusItem->id,
        'starts_at' => '2027-01-06T09:00:00',
        'ends_at' => '2027-01-06T09:30:00',
    ])->assertSessionHasErrors('focus_item_id');

    expect(TimeboxItem::count())->toBe(0);
})->with([
    'another user\'s focus item' => [fn (User $user) => FocusItem::factory()->create()],
    'a focus item the user created for someone else' => [fn (User $user) => FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => User::factory()->create()->id])],
    'a closed focus item' => [fn (User $user) => FocusItem::factory()->create(['creating_user_id' => $user->id, 'status' => FocusStatus::Closed])],
]);

test('a time box must end after it starts', function (string $field, array $times) {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('timebox-items.store'), ['focus_item_id' => $focusItem->id, ...$times])
        ->assertSessionHasErrors($field);
})->with([
    'end before start' => ['ends_at', ['starts_at' => '2027-01-06T09:00:00', 'ends_at' => '2027-01-06T08:30:00']],
    'end equals start' => ['ends_at', ['starts_at' => '2027-01-06T09:00:00', 'ends_at' => '2027-01-06T09:00:00']],
    'not a date' => ['starts_at', ['starts_at' => 'tomorrow-ish', 'ends_at' => '2027-01-06T09:00:00']],
]);

test('moving or resizing a time box stores its new times', function () {
    $user = User::factory()->create();
    $item = TimeboxItem::factory()
        ->for(TimeboxCalendar::factory()->for($user))
        ->create(['starts_at' => '2027-01-06 09:00:00', 'ends_at' => '2027-01-06 09:30:00']);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->patch(route('timebox-items.update', $item), [
            'starts_at' => '2027-01-07T13:15:00',
            'ends_at' => '2027-01-07T14:00:00',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    $item->refresh();

    expect($item->starts_at->format('Y-m-d H:i'))->toBe('2027-01-07 13:15')
        ->and($item->ends_at->format('Y-m-d H:i'))->toBe('2027-01-07 14:00');
});

test('a moved time box must still end after it starts', function () {
    $user = User::factory()->create();
    $item = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create();

    $this->actingAs($user)->patch(route('timebox-items.update', $item), [
        'starts_at' => '2027-01-07T13:15:00',
        'ends_at' => '2027-01-07T13:00:00',
    ])->assertSessionHasErrors('ends_at');
});

test('a user cannot move another user\'s time box', function () {
    $item = TimeboxItem::factory()->create(['starts_at' => '2027-01-06 09:00:00', 'ends_at' => '2027-01-06 09:30:00']);

    $this->actingAs(User::factory()->create())
        ->patch(route('timebox-items.update', $item), [
            'starts_at' => '2027-01-07T13:15:00',
            'ends_at' => '2027-01-07T14:00:00',
        ])
        ->assertForbidden();

    expect($item->refresh()->starts_at->format('Y-m-d H:i'))->toBe('2027-01-06 09:00');
});

test('guests cannot plan or move time boxes', function () {
    $item = TimeboxItem::factory()->create();

    $this->post(route('timebox-items.store'))->assertRedirect(route('login'));
    $this->patch(route('timebox-items.update', $item))->assertRedirect(route('login'));
});

test('a time box\'s title and description can be edited without changing its times', function () {
    $user = User::factory()->create();
    $item = TimeboxItem::factory()
        ->for(TimeboxCalendar::factory()->for($user))
        ->create(['starts_at' => '2027-01-06 09:00:00', 'ends_at' => '2027-01-06 09:30:00']);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->patch(route('timebox-items.update', $item), [
            'title' => 'Write the report',
            'description' => 'First draft only.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    $item->refresh();

    expect($item->title)->toBe('Write the report')
        ->and($item->description)->toBe('First draft only.')
        ->and($item->starts_at->format('Y-m-d H:i'))->toBe('2027-01-06 09:00')
        ->and($item->ends_at->format('Y-m-d H:i'))->toBe('2027-01-06 09:30');
});

test('a time box\'s description can be cleared', function () {
    $user = User::factory()->create();
    $item = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create(['description' => 'Old notes']);

    $this->actingAs($user)->patch(route('timebox-items.update', $item), [
        'title' => $item->title,
        'description' => null,
    ])->assertSessionHasNoErrors();

    expect($item->refresh()->description)->toBeNull();
});

test('an edited time box needs a title of at most 255 characters', function (string $title) {
    $user = User::factory()->create();
    $item = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create(['title' => 'Original']);

    $this->actingAs($user)
        ->patch(route('timebox-items.update', $item), ['title' => $title])
        ->assertSessionHasErrors('title');

    expect($item->refresh()->title)->toBe('Original');
})->with([
    'empty' => [''],
    'too long' => [str_repeat('a', 256)],
]);

test('a start or end time cannot be changed on its own', function (array $times, string $field) {
    $user = User::factory()->create();
    $item = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create();

    $this->actingAs($user)
        ->patch(route('timebox-items.update', $item), $times)
        ->assertSessionHasErrors($field);
})->with([
    'only a start' => [['starts_at' => '2027-01-07T13:15:00'], 'ends_at'],
    'only an end' => [['ends_at' => '2027-01-07T13:15:00'], 'starts_at'],
]);

test('a user cannot edit another user\'s time box', function () {
    $item = TimeboxItem::factory()->create(['title' => 'Original']);

    $this->actingAs(User::factory()->create())
        ->patch(route('timebox-items.update', $item), ['title' => 'Taken over'])
        ->assertForbidden();

    expect($item->refresh()->title)->toBe('Original');
});

test('a user can delete a time box, which leaves its focus item in place', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    $item = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create(['focus_item_id' => $focusItem->id]);

    $this->actingAs($user)
        ->from(route('calendar'))
        ->delete(route('timebox-items.destroy', $item))
        ->assertRedirect(route('calendar'));

    expect(TimeboxItem::find($item->id))->toBeNull()
        ->and($focusItem->fresh())->not->toBeNull();
});

test('a user cannot delete another user\'s time box', function () {
    $item = TimeboxItem::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('timebox-items.destroy', $item))
        ->assertForbidden();

    expect(TimeboxItem::find($item->id))->not->toBeNull();
});

test('guests cannot delete time boxes', function () {
    $item = TimeboxItem::factory()->create();

    $this->delete(route('timebox-items.destroy', $item))->assertRedirect(route('login'));
});
