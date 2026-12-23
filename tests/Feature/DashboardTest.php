<?php

use App\Enums\FocusStatus;
use App\Models\FocusItem;
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;
use App\Models\UserSetting;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Wednesday 6 January 2027.
    $this->travelTo('2027-01-06 10:00:00');
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the calendar follows the user\'s settings: days shown, weekends, interval and work hours', function () {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create([
        'calendar_days' => 5,
        'calendar_interval_minutes' => 30,
        'new_item_minutes' => 45,
        'work_day_starts_at' => '07:30',
        'work_day_ends_at' => '16:00',
        'workdays' => [1, 2, 3, 4, 5],
        'show_weekends' => false,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('calendar', [
                'start' => '2027-01-06',
                'previousStart' => '2026-12-30',
                'nextStart' => '2027-01-13',
                'dayCount' => 5,
                'hiddenDays' => [0, 6],
                'days' => ['2027-01-06', '2027-01-07', '2027-01-08', '2027-01-11', '2027-01-12'],
                'intervalMinutes' => 30,
                'newItemMinutes' => 45,
                'workDayStartsAt' => '07:30',
                'workDayEndsAt' => '16:00',
                'workdays' => [1, 2, 3, 4, 5],
            ]),
        );
});

test('users without settings get the default calendar', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.dayCount', 5)
            ->where('calendar.hiddenDays', [0, 6])
            ->where('calendar.intervalMinutes', 15)
            ->where('calendar.workDayStartsAt', '08:00'),
        );

    expect($user->settings()->exists())->toBeTrue();
});

test('the calendar can start at another date', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['date' => '2027-01-14']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.start', '2027-01-14')
            ->where('calendar.nextStart', '2027-01-21'),
        );
});

test('a start on a hidden day moves to the next visible day', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['date' => '2027-01-16']))
        ->assertInertia(fn (Assert $page) => $page->where('calendar.start', '2027-01-18'));
});

test('with weekends shown the calendar includes them', function () {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create(['calendar_days' => 3, 'show_weekends' => true]);

    $this->actingAs($user)
        ->get(route('dashboard', ['date' => '2027-01-08']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.dayCount', 3)
            ->where('calendar.hiddenDays', [])
            ->where('calendar.days', ['2027-01-08', '2027-01-09', '2027-01-10'])
            ->where('calendar.nextStart', '2027-01-11'),
        );
});

test('an invalid date is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['date' => 'not-a-date']))
        ->assertSessionHasErrors('date');
});

test('the calendar shows only the user\'s own time boxes inside the window', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id]);

    $inside = TimeboxItem::factory()->for($calendar)->create([
        'title' => 'Write report',
        'description' => 'Quarterly numbers',
        'focus_item_id' => $focusItem->id,
        'starts_at' => '2027-01-12 09:00:00',
        'ends_at' => '2027-01-12 09:30:00',
    ]);
    $saturday = TimeboxItem::factory()->for($calendar)->create([
        'title' => 'Weekend task',
        'description' => null,
        'starts_at' => '2027-01-09 10:00:00',
        'ends_at' => '2027-01-09 11:00:00',
    ]);
    TimeboxItem::factory()->for($calendar)->create(['starts_at' => '2027-01-05 09:00:00', 'ends_at' => '2027-01-05 10:00:00']);
    TimeboxItem::factory()->for($calendar)->create(['starts_at' => '2027-01-13 09:00:00', 'ends_at' => '2027-01-13 10:00:00']);
    TimeboxItem::factory()->create(['starts_at' => '2027-01-07 09:00:00', 'ends_at' => '2027-01-07 10:00:00']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeboxItems', [
                [
                    'id' => $saturday->id,
                    'title' => 'Weekend task',
                    'description' => null,
                    'start' => '2027-01-09T10:00:00',
                    'end' => '2027-01-09T11:00:00',
                    'focusItemId' => null,
                ],
                [
                    'id' => $inside->id,
                    'title' => 'Write report',
                    'description' => 'Quarterly numbers',
                    'start' => '2027-01-12T09:00:00',
                    'end' => '2027-01-12T09:30:00',
                    'focusItemId' => $focusItem->id,
                ],
            ]),
        );
});

test('the focus item panel lists the user\'s open focus items, due first, with how often each is planned', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();

    $later = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Later', 'due_at' => '2027-02-01 12:00:00']);
    $soon = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Soon', 'due_at' => '2027-01-08 12:00:00', 'status' => FocusStatus::OnHold]);
    $undated = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Any time']);
    FocusItem::factory()->create(['creating_user_id' => $user->id, 'status' => FocusStatus::Closed]);
    FocusItem::factory()->create();
    TimeboxItem::factory()->for($calendar)->count(2)->create(['focus_item_id' => $soon->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('focusItems', [
                ['id' => $soon->id, 'title' => 'Soon', 'dueAt' => '2027-01-08', 'plannedCount' => 2],
                ['id' => $later->id, 'title' => 'Later', 'dueAt' => '2027-02-01', 'plannedCount' => 0],
                ['id' => $undated->id, 'title' => 'Any time', 'dueAt' => null, 'plannedCount' => 0],
            ]),
        );
});
