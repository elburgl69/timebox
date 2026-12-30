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
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;
use App\Notifications\TimeboxAlarm;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;

beforeEach(function () {
    config(['webpush.vapid.public_key' => 'test-public-key', 'webpush.vapid.private_key' => 'test-private-key']);
    Notification::fake();
    $this->travelTo(Carbon::parse('2027-01-06 09:00:00', 'UTC'));
});

/**
 * A time box from 10:00 to 11:00 Amsterdam time (09:00–10:00 UTC) on 6 January 2027, for a focus item of its owner.
 *
 * @param  array<string, mixed>  $attributes
 */
function timeboxWithAlarm(array $attributes = [], ?User $user = null): TimeboxItem
{
    $user ??= User::factory()->create();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'user_id' => $user->id, 'title' => 'Write report']);

    return TimeboxItem::factory()->for(TimeboxCalendar::factory()->for($user))->create([
        'focus_item_id' => $focusItem->id,
        'title' => 'Write report',
        'starts_at' => '2027-01-06 10:00:00',
        'ends_at' => '2027-01-06 11:00:00',
        'started_at' => Carbon::parse('2027-01-06 09:00:00', 'UTC'),
        'alarm_at' => Carbon::parse('2027-01-06 09:55:00', 'UTC'),
        ...$attributes,
    ]);
}

test('the alarm of a started time box goes to its owner when it is due, once', function () {
    $timeboxItem = timeboxWithAlarm();
    $owner = $timeboxItem->timeboxCalendar->user;

    $this->travelTo(Carbon::parse('2027-01-06 09:54:59', 'UTC'));
    $this->artisan('timebox:send-alarms')->assertSuccessful();
    Notification::assertNothingSent();

    $this->travelTo(Carbon::parse('2027-01-06 09:55:00', 'UTC'));
    $this->artisan('timebox:send-alarms')->assertSuccessful();
    $this->artisan('timebox:send-alarms')->assertSuccessful();

    Notification::assertSentToTimes($owner, TimeboxAlarm::class, 1);
    Notification::assertSentTo($owner, TimeboxAlarm::class, fn (TimeboxAlarm $alarm, array $channels) => $alarm->timeboxItem->is($timeboxItem)
        && $channels === [WebPushChannel::class]);
    expect($timeboxItem->fresh()->alarm_sent_at?->toDateTimeString())->toBe('2027-01-06 09:55:00');
});

test('no alarm goes for a time box that isn\'t started', function () {
    timeboxWithAlarm(['started_at' => null, 'alarm_at' => null]);
    $this->travelTo(Carbon::parse('2027-01-06 10:30:00', 'UTC'));

    $this->artisan('timebox:send-alarms')->assertSuccessful();

    Notification::assertNothingSent();
});

test('an alarm more than 30 minutes late is marked as gone without a push', function () {
    $timeboxItem = timeboxWithAlarm();
    $this->travelTo(Carbon::parse('2027-01-06 10:26:00', 'UTC'));

    $this->artisan('timebox:send-alarms')->assertSuccessful();

    Notification::assertNothingSent();
    expect($timeboxItem->fresh()->alarm_sent_at)->not->toBeNull();
});

test('the alarm is in the owner\'s language and opens the time box\'s log', function (bool $reserved, string $title) {
    $timeboxItem = timeboxWithAlarm($reserved ? [] : ['alarm_at' => Carbon::parse('2027-01-06 10:00:00', 'UTC')], User::factory()->create(['locale' => 'nl']));
    $this->travelTo($timeboxItem->alarm_at);

    $this->artisan('timebox:send-alarms')->assertSuccessful();

    Notification::assertSentTo($timeboxItem->timeboxCalendar->user, TimeboxAlarm::class, function (TimeboxAlarm $alarm, array $channels, User $owner, ?string $locale) use ($timeboxItem, $title) {
        App::setLocale('nl');
        $message = $alarm->toWebPush($owner, $alarm)->toArray();

        return $locale === 'nl'
            && $message['title'] === $title
            && $message['body'] === 'Schrijf in het logboek wat je hebt gedaan.'
            && $message['tag'] === 'timebox-alarm-'.$timeboxItem->id
            && $message['requireInteraction'] === true
            && $message['data'] === [
                'url' => route('calendar', ['date' => '2027-01-06', 'log' => $timeboxItem->id]),
                'timeboxItemId' => $timeboxItem->id,
                'focusItemId' => $timeboxItem->focus_item_id,
            ];
    });
})->with([
    'with time reserved for the log' => [true, 'Tijdblok eindigt: Write report'],
    'at the end' => [false, 'Tijdblok afgelopen: Write report'],
]);

test('the alarms are sent every 15 seconds, one run at a time', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains((string) $event->command, 'timebox:send-alarms'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->repeatSeconds)->toBe(15)
        ->and($event->withoutOverlapping)->toBeTrue();
});
