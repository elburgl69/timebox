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

use App\Models\CalendarConnection;
use App\Support\Microsoft\CalendarConnectionExpired;
use App\Support\Microsoft\OutlookCalendar;
use App\Support\Microsoft\OutlookCalendarException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    configureMicrosoft();
    Http::preventStrayRequests();
});

test('appointments are fetched for the window and shown in the user\'s time zone, summer time included', function () {
    Http::fake([
        'graph.microsoft.com/v1.0/me/calendarView*' => Http::response(['value' => [
            outlookEvent(),
            outlookEvent([
                'id' => 'summer',
                'start' => ['dateTime' => '2027-07-01T08:00:00.0000000'],
                'end' => ['dateTime' => '2027-07-01T08:30:00.0000000'],
            ]),
        ]]),
    ]);
    $connection = CalendarConnection::factory()->create(['access_token' => 'token-1']);

    $appointments = OutlookCalendar::for($connection)->appointments(
        CarbonImmutable::parse('2027-01-06', 'Europe/Amsterdam'),
        CarbonImmutable::parse('2027-01-11', 'Europe/Amsterdam'),
        'Europe/Amsterdam',
    );

    expect(array_map(fn ($appointment) => $appointment->toArray(), $appointments))->toBe([
        [
            'id' => 'AAMkAD/event+1=',
            'title' => 'Team meeting',
            'start' => '2027-01-06T09:00:00',
            'end' => '2027-01-06T10:00:00',
            'allDay' => false,
            'location' => 'Room 1',
            'organizer' => 'Leo',
            'isOrganizer' => true,
            'isMeeting' => false,
            'showAs' => 'busy',
            'webLink' => 'https://outlook.office365.com/owa/?itemid=1',
            'lastModified' => '2027-01-01T10:00:00Z',
            'canMove' => true,
            'deleteAction' => 'delete',
        ],
        [
            'id' => 'summer',
            'title' => 'Team meeting',
            'start' => '2027-07-01T10:00:00',
            'end' => '2027-07-01T10:30:00',
            'allDay' => false,
            'location' => 'Room 1',
            'organizer' => 'Leo',
            'isOrganizer' => true,
            'isMeeting' => false,
            'showAs' => 'busy',
            'webLink' => 'https://outlook.office365.com/owa/?itemid=1',
            'lastModified' => '2027-01-01T10:00:00Z',
            'canMove' => true,
            'deleteAction' => 'delete',
        ],
    ]);

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://graph.microsoft.com/v1.0/me/calendarView')
        && $request->hasHeader('Authorization', 'Bearer token-1')
        && $request['startDateTime'] === '2027-01-05T23:00:00Z'
        && $request['endDateTime'] === '2027-01-10T23:00:00Z');
});

test('every page of appointments is read, and cancelled appointments are left out', function () {
    Http::fake([
        // The first pattern that matches wins, so the next page comes before the first.
        'graph.microsoft.com/v1.0/me/calendarView/next-page*' => Http::response(['value' => [outlookEvent(['id' => 'second'])]]),
        'graph.microsoft.com/v1.0/me/calendarView*' => Http::response([
            'value' => [outlookEvent(['id' => 'first']), outlookEvent(['id' => 'cancelled', 'isCancelled' => true])],
            '@odata.nextLink' => 'https://graph.microsoft.com/v1.0/me/calendarView/next-page?$skip=2',
        ]),
    ]);

    $appointments = OutlookCalendar::for(CalendarConnection::factory()->create())->appointments(
        CarbonImmutable::parse('2027-01-06', 'UTC'),
        CarbonImmutable::parse('2027-01-07', 'UTC'),
        'UTC',
    );

    expect(array_map(fn ($appointment) => $appointment->id, $appointments))->toBe(['first', 'second']);
});

test('all-day appointments keep their dates, and meetings organised by others can only be declined', function () {
    Http::fake([
        'graph.microsoft.com/*' => Http::response(['value' => [
            outlookEvent([
                'isAllDay' => true,
                'start' => ['dateTime' => '2027-01-07T00:00:00.0000000'],
                'end' => ['dateTime' => '2027-01-08T00:00:00.0000000'],
            ]),
            outlookEvent([
                'id' => 'invited',
                'isOrganizer' => false,
                'organizer' => ['emailAddress' => ['name' => 'Anna']],
            ]),
            outlookEvent([
                'id' => 'own-meeting',
                'attendees' => [['emailAddress' => ['name' => 'Bram']]],
            ]),
        ]]),
    ]);

    $appointments = OutlookCalendar::for(CalendarConnection::factory()->create())->appointments(
        CarbonImmutable::parse('2027-01-06', 'Europe/Amsterdam'),
        CarbonImmutable::parse('2027-01-11', 'Europe/Amsterdam'),
        'Europe/Amsterdam',
    );

    [$allDay, $invited, $ownMeeting] = array_map(fn ($appointment) => $appointment->toArray(), $appointments);

    expect($allDay)->toMatchArray(['start' => '2027-01-07', 'end' => '2027-01-08', 'allDay' => true, 'canMove' => false])
        ->and($invited)->toMatchArray(['organizer' => 'Anna', 'isOrganizer' => false, 'isMeeting' => true, 'canMove' => false, 'deleteAction' => 'decline'])
        ->and($ownMeeting)->toMatchArray(['isMeeting' => true, 'canMove' => true, 'deleteAction' => 'delete']);
});

test('an expired access token is refreshed first, and the new tokens are kept', function () {
    Http::fake([
        'login.microsoftonline.com/common/oauth2/v2.0/token' => Http::response([
            'access_token' => 'new-access',
            'refresh_token' => 'new-refresh',
            'expires_in' => 3600,
        ]),
        'graph.microsoft.com/*' => Http::response(['value' => []]),
    ]);
    $connection = CalendarConnection::factory()->expired()->create(['refresh_token' => 'old-refresh']);

    OutlookCalendar::for($connection)->appointments(CarbonImmutable::parse('2027-01-06'), CarbonImmutable::parse('2027-01-07'), 'UTC');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://login.microsoftonline.com/common/oauth2/v2.0/token'
        && $request['grant_type'] === 'refresh_token'
        && $request['refresh_token'] === 'old-refresh'
        && $request['client_id'] === 'client-id'
        && str_contains($request['scope'], 'Calendars.ReadWrite'));
    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://graph.microsoft.com')
        && $request->hasHeader('Authorization', 'Bearer new-access'));

    $connection->refresh();

    expect($connection->access_token)->toBe('new-access')
        ->and($connection->refresh_token)->toBe('new-refresh')
        ->and($connection->token_expires_at->isFuture())->toBeTrue();
});

test('a refresh token that no longer works asks the user to connect again', function () {
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['error' => 'invalid_grant'], 400),
    ]);
    $connection = CalendarConnection::factory()->expired()->create();

    expect(fn () => OutlookCalendar::for($connection)->appointments(CarbonImmutable::parse('2027-01-06'), CarbonImmutable::parse('2027-01-07'), 'UTC'))
        ->toThrow(CalendarConnectionExpired::class);

    expect($connection->refresh()->needs_reconnect)->toBeTrue();
});

test('moving sends the new times in UTC, and deleting or declining uses the matching Graph call', function () {
    Http::fake(['graph.microsoft.com/*' => Http::response(null, 204)]);
    $calendar = OutlookCalendar::for(CalendarConnection::factory()->create());

    $calendar->move('AAMkAD/event+1=', CarbonImmutable::parse('2027-01-06 09:30', 'Europe/Amsterdam'), CarbonImmutable::parse('2027-01-06 10:30', 'Europe/Amsterdam'));
    $calendar->delete('AAMkAD/event+1=');
    $calendar->decline('AAMkAD/event+1=');

    $url = 'https://graph.microsoft.com/v1.0/me/events/'.rawurlencode('AAMkAD/event+1=');

    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH' && $request->url() === $url
        && $request['start'] === ['dateTime' => '2027-01-06T08:30:00', 'timeZone' => 'UTC']
        && $request['end'] === ['dateTime' => '2027-01-06T09:30:00', 'timeZone' => 'UTC']);
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->url() === $url);
    Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->url() === $url.'/decline'
        && $request['sendResponse'] === true);
});

test('Graph errors become messages the user can read', function (int $status, string $code, string $message) {
    Http::fake(['graph.microsoft.com/*' => Http::response(['error' => ['code' => $code, 'message' => 'Graph says no']], $status)]);

    expect(fn () => OutlookCalendar::for(CalendarConnection::factory()->create())->delete('gone'))
        ->toThrow(OutlookCalendarException::class, $message);
})->with([
    'deleted in Outlook' => [404, 'ErrorItemNotFound', 'This appointment no longer exists in Outlook.'],
    'occurrence past its neighbour' => [400, 'ErrorOccurrenceCrossingBoundary', 'A recurring appointment cannot be moved past another occurrence of the same series.'],
    'anything else' => [503, 'ServiceUnavailable', 'Outlook could not be reached. Try again later.'],
]);
