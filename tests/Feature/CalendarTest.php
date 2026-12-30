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
use App\Models\CalendarConnection;
use App\Models\FocusItem;
use App\Models\Group;
use App\Models\Organisation;
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Wednesday 6 January 2027.
    $this->travelTo('2027-01-06 10:00:00');
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('calendar'));
    $response->assertRedirect(route('login'));
});

test('the old dashboard address redirects to the calendar', function () {
    $this->get('/dashboard')->assertRedirect('/calendar')->assertStatus(301);
});

test('authenticated users can visit the calendar', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('calendar'));
    $response->assertOk();
});

test('the calendar follows the user\'s settings: days shown, interval and work hours', function () {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create([
        'calendar_days' => 5,
        'calendar_interval_minutes' => 30,
        'new_item_minutes' => 45,
        'work_day_starts_at' => '07:30',
        'work_day_ends_at' => '16:00',
        'workdays' => [1, 2, 3, 4, 5],
        'use_available_time' => true,
    ]);

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Calendar')
            ->where('calendar', [
                'start' => '2027-01-06',
                'dayCount' => 5,
                'intervalMinutes' => 30,
                'newItemMinutes' => 45,
                'useAvailableTime' => true,
                'workDayStartsAt' => '07:30',
                'workDayEndsAt' => '16:00',
                'workdays' => [1, 2, 3, 4, 5],
            ]),
        );
});

test('users without settings get the default calendar', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.dayCount', 5)
            ->where('calendar.intervalMinutes', 15)
            ->where('calendar.workDayStartsAt', '08:00'),
        );

    expect($user->settings()->exists())->toBeTrue();
});

test('the calendar opens on today in the user\'s time zone', function (string $timezone, string $now, string $today) {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create(['timezone' => $timezone]);
    $this->travelTo($now);

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.start', $today),
        );
})->with([
    'just after midnight in Amsterdam' => ['Europe/Amsterdam', '2027-01-06 23:30:00', '2027-01-07'],
    'in the evening in New York' => ['America/New_York', '2027-01-07 02:00:00', '2027-01-06'],
]);

test('the calendar can start at another date', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar', ['date' => '2027-01-14']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.start', '2027-01-14'),
        );
});

test('the calendar shows weekends too, and can start on one', function () {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create(['calendar_days' => 3]);

    $this->actingAs($user)
        ->get(route('calendar', ['date' => '2027-01-09']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.start', '2027-01-09')
            ->where('calendar.dayCount', 3),
        );
});

test('an invalid date is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar', ['date' => 'not-a-date']))
        ->assertSessionHasErrors('date');
});

test('the calendar shows only the user\'s own time boxes inside the window', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $focusItem = FocusItem::factory()->create([
        'creating_user_id' => $user->id,
        'title' => 'Report',
        'description' => null,
        'status' => FocusStatus::Closed,
        'due_at' => null,
    ]);

    $inside = TimeboxItem::factory()->for($calendar)->create([
        'title' => 'Write report',
        'description' => 'Quarterly numbers',
        'focus_item_id' => $focusItem->id,
        'starts_at' => '2027-01-10 09:00:00',
        'ends_at' => '2027-01-10 09:30:00',
    ]);
    $saturday = TimeboxItem::factory()->for($calendar)->create([
        'title' => 'Weekend task',
        'description' => null,
        'starts_at' => '2027-01-09 10:00:00',
        'ends_at' => '2027-01-09 11:00:00',
    ]);
    TimeboxItem::factory()->for($calendar)->create(['starts_at' => '2027-01-05 09:00:00', 'ends_at' => '2027-01-05 10:00:00']);
    TimeboxItem::factory()->for($calendar)->create(['starts_at' => '2027-01-11 09:00:00', 'ends_at' => '2027-01-11 10:00:00']);
    TimeboxItem::factory()->create(['starts_at' => '2027-01-07 09:00:00', 'ends_at' => '2027-01-07 10:00:00']);

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeboxItems', [
                [
                    'id' => $saturday->id,
                    'title' => 'Weekend task',
                    'description' => null,
                    'start' => '2027-01-09T10:00:00',
                    'end' => '2027-01-09T11:00:00',
                    'focusItemId' => null,
                    'focusItem' => null,
                    'canWork' => false,
                    'startableFrom' => null,
                    'startableUntil' => null,
                    'startedAt' => null,
                    'alarmAt' => null,
                    'alarmSent' => false,
                ],
                [
                    'id' => $inside->id,
                    'title' => 'Write report',
                    'description' => 'Quarterly numbers',
                    'start' => '2027-01-10T09:00:00',
                    'end' => '2027-01-10T09:30:00',
                    'focusItemId' => $focusItem->id,
                    'focusItem' => [
                        'id' => $focusItem->id,
                        'title' => 'Report',
                        'description' => null,
                        'status' => 'closed',
                        'parentId' => null,
                        'parentTitle' => null,
                        'userId' => $user->id,
                        'dueAt' => null,
                    ],
                    'canWork' => true,
                    'startableFrom' => '2027-01-10T07:45:00+00:00',
                    'startableUntil' => '2027-01-10T08:30:00+00:00',
                    'startedAt' => null,
                    'alarmAt' => null,
                    'alarmSent' => false,
                ],
            ]),
        );
});

test('time boxes say whether the user can start work on them, when it started and when its alarm goes', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $delegated = FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => User::factory()->create()->id]);
    $own = FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => $user->id]);
    $started = TimeboxItem::factory()->for($calendar)->create([
        'focus_item_id' => $own->id,
        'starts_at' => '2027-01-07 10:00:00',
        'ends_at' => '2027-01-07 11:00:00',
        'started_at' => '2027-01-07 09:02:00',
        'alarm_at' => '2027-01-07 09:55:00',
        'alarm_sent_at' => '2027-01-07 09:55:00',
    ]);
    $forDelegated = TimeboxItem::factory()->for($calendar)->create([
        'focus_item_id' => $delegated->id,
        'starts_at' => '2027-01-07 12:00:00',
        'ends_at' => '2027-01-07 13:00:00',
    ]);

    $this->actingAs($user)
        ->get(route('calendar', ['date' => '2027-01-07']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeboxItems.0.id', $started->id)
            ->where('timeboxItems.0.canWork', true)
            ->where('timeboxItems.0.startedAt', '2027-01-07T09:02:00+00:00')
            ->where('timeboxItems.0.alarmAt', '2027-01-07T09:55:00+00:00')
            ->where('timeboxItems.0.alarmSent', true)
            ->where('timeboxItems.0.startableFrom', '2027-01-07T08:45:00+00:00')
            ->where('timeboxItems.0.startableUntil', '2027-01-07T10:00:00+00:00')
            ->where('timeboxItems.1.id', $forDelegated->id)
            ->where('timeboxItems.1.canWork', false)
            ->where('timeboxItems.1.startableFrom', null),
        );
});

test('the log parameter opens the log of one of the user\'s time boxes', function () {
    $user = User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => $user->id, 'title' => 'Report']);
    $timeboxItem = TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create([
        'focus_item_id' => $focusItem->id,
        'starts_at' => '2027-01-07 10:00:00',
        'ends_at' => '2027-01-07 11:00:00',
    ]);
    $someoneElses = TimeboxItem::factory()->create(['focus_item_id' => FocusItem::factory()]);

    $this->actingAs($user)
        ->get(route('calendar', ['date' => '2027-01-07', 'log' => $timeboxItem->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('logTarget.id', $timeboxItem->id)
            ->where('logTarget.focusItem.title', 'Report'),
        );

    $this->actingAs($user)
        ->get(route('calendar', ['log' => $someoneElses->id]))
        ->assertInertia(fn (Assert $page) => $page->where('logTarget', null));

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page->where('logTarget', null));
});

test('every page knows the public key for alarms and the user\'s alarms still to go', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => $user->id, 'title' => 'Report']);
    $running = TimeboxItem::factory()->for($calendar)->create([
        'focus_item_id' => $focusItem->id,
        'title' => 'Report',
        'starts_at' => '2027-01-07 10:00:00',
        'ends_at' => '2027-01-07 11:00:00',
        'started_at' => '2027-01-07 09:02:00',
        'alarm_at' => '2027-01-07 09:55:00',
    ]);
    TimeboxItem::factory()->for($calendar)->create(['focus_item_id' => $focusItem->id, 'started_at' => '2027-01-07 08:00:00', 'alarm_at' => '2027-01-07 08:55:00', 'alarm_sent_at' => '2027-01-07 08:55:00']);
    TimeboxItem::factory()->create(['focus_item_id' => FocusItem::factory(), 'started_at' => '2027-01-07 09:00:00', 'alarm_at' => '2027-01-07 09:50:00']);

    $this->actingAs($user)
        ->get(route('timebox-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('webPushPublicKey', null)
            ->where('timeboxAlarms', [[
                'timeboxItemId' => $running->id,
                'focusItemId' => $focusItem->id,
                'title' => 'Report',
                'date' => '2027-01-07',
                'alarmAt' => '2027-01-07T09:55:00+00:00',
            ]]),
        );

    config(['webpush.vapid.public_key' => 'test-public-key', 'webpush.vapid.private_key' => 'test-private-key']);

    $this->actingAs($user)
        ->get(route('timebox-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('webPushPublicKey', 'test-public-key'));
});

test('the focus item panel lists the user\'s focus items as a tree, closed ones included, with who they are assigned to and what the user may do with each', function () {
    $user = User::factory()->create(['name' => 'Leo']);
    $colleague = User::factory()->create(['name' => 'Anna']);

    $later = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Later', 'description' => 'Some day', 'due_at' => '2027-02-01 12:00:00']);
    $soon = FocusItem::factory()->for($later, 'parent')->create(['creating_user_id' => $user->id, 'title' => 'Soon', 'description' => null, 'due_at' => '2027-01-08 12:30:00', 'status' => FocusStatus::OnHold]);
    $delegated = FocusItem::factory()->for($later, 'parent')->create(['creating_user_id' => $user->id, 'user_id' => $colleague->id, 'title' => 'Delegated', 'description' => null]);
    $finished = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Finished', 'description' => null, 'status' => FocusStatus::Closed]);
    $assigned = FocusItem::factory()->accepted()->create(['creating_user_id' => $colleague->id, 'user_id' => $user->id, 'title' => 'Assigned to me', 'description' => null]);
    FocusItem::factory()->create();

    $details = fn (FocusItem $item, array $fields): array => [
        'id' => $item->id,
        'title' => $item->title,
        'description' => $item->description,
        'status' => $item->status->value,
        'parentId' => null,
        'parentTitle' => null,
        'userId' => $user->id,
        'dueAt' => null,
        'depth' => 0,
        'treeParentId' => null,
        'hasChildren' => false,
        'assigneeName' => 'Leo',
        'isAssignedToMe' => true,
        'canEdit' => true,
        'canDelete' => true,
        'isAwaitingAcceptance' => false,
        'declinedByName' => null,
        'canGiveBack' => false,
        ...$fields,
    ];

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('focusItems', [
                $details($later->refresh(), ['dueAt' => '2027-02-01 12:00', 'hasChildren' => true]),
                $details($soon->refresh(), ['parentId' => $later->id, 'parentTitle' => 'Later', 'dueAt' => '2027-01-08 12:30', 'depth' => 1, 'treeParentId' => $later->id]),
                $details($delegated->refresh(), ['parentId' => $later->id, 'parentTitle' => 'Later', 'depth' => 1, 'treeParentId' => $later->id, 'userId' => $colleague->id, 'assigneeName' => 'Anna', 'isAssignedToMe' => false, 'isAwaitingAcceptance' => true]),
                $details($finished->refresh(), []),
                $details($assigned->refresh(), ['canDelete' => false, 'canGiveBack' => true]),
            ]),
        );
});

test('the calendar offers the focus item statuses, and the user and their group and organisation members to assign to', function () {
    $user = User::factory()->create(['name' => 'Leo']);
    $groupMember = User::factory()->create(['name' => 'Anna']);
    $organisationMember = User::factory()->create(['name' => 'Bram']);
    User::factory()->create(['name' => 'Stranger']);
    Group::factory()->create()->members()->attach([$user->id, $groupMember->id]);
    Organisation::factory()->create()->members()->attach([$user->id, $organisationMember->id]);

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('assignees', [
                ['id' => $groupMember->id, 'name' => 'Anna'],
                ['id' => $organisationMember->id, 'name' => 'Bram'],
                ['id' => $user->id, 'name' => 'Leo'],
            ])
            ->where('focusStatuses', [
                ['value' => 'open', 'label' => 'Open'],
                ['value' => 'on_hold', 'label' => 'On hold'],
                ['value' => 'awaiting_external_input', 'label' => 'Awaiting external input'],
                ['value' => 'closed', 'label' => 'Closed'],
            ]),
        );
});

test('without a configured Microsoft app the calendar shows no Outlook appointments', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('appointments')
            ->loadDeferredProps('outlook', fn (Assert $reload) => $reload
                ->where('appointments', ['enabled' => false, 'connected' => false, 'needsReconnect' => false, 'error' => null, 'items' => []])
            )
        );
});

test('a user without a connected Outlook calendar is invited to connect one', function () {
    configureMicrosoft();

    $this->actingAs(User::factory()->create())
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps('outlook', fn (Assert $reload) => $reload
                ->where('appointments', ['enabled' => true, 'connected' => false, 'needsReconnect' => false, 'error' => null, 'items' => []])
            )
        );
});

test('the calendar loads the user\'s Outlook appointments for its days, in their time zone', function () {
    configureMicrosoft();
    Http::preventStrayRequests();
    Http::fake(['graph.microsoft.com/*' => Http::response(['value' => [outlookEvent()]])]);
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create(['calendar_days' => 3, 'timezone' => 'Europe/London']);
    CalendarConnection::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps('outlook', fn (Assert $reload) => $reload
                ->where('appointments.connected', true)
                ->where('appointments.items.0.id', 'AAMkAD/event+1=')
                ->where('appointments.items.0.start', '2027-01-06T08:00:00')
            )
        );

    Http::assertSent(fn (Request $request) => $request['startDateTime'] === '2027-01-06T00:00:00Z'
        && $request['endDateTime'] === '2027-01-09T00:00:00Z');
});

test('the calendar still works when Outlook fails or the connection has expired', function () {
    configureMicrosoft();
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['error' => 'invalid_grant'], 400),
        'graph.microsoft.com/*' => Http::response(['error' => ['code' => 'ServiceUnavailable']], 503),
    ]);
    $expired = User::factory()->create();
    CalendarConnection::factory()->expired()->for($expired)->create();
    $failing = User::factory()->create();
    CalendarConnection::factory()->for($failing)->create();

    $this->actingAs($expired)
        ->get(route('calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps('outlook', fn (Assert $reload) => $reload
                ->where('appointments.needsReconnect', true)
                ->where('appointments.items', [])
            )
        );

    $this->actingAs($failing)
        ->get(route('calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps('outlook', fn (Assert $reload) => $reload
                ->where('appointments.error', 'Outlook could not be reached. Try again later.')
                ->where('appointments.items', [])
            )
        );
});
