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
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    configureMicrosoft();
    Http::preventStrayRequests();

    $this->user = User::factory()->create();
    UserSetting::factory()->for($this->user)->create(['timezone' => 'Europe/Amsterdam']);
    CalendarConnection::factory()->for($this->user)->create();
    $this->eventUrl = 'https://graph.microsoft.com/v1.0/me/events/'.rawurlencode('AAMkAD/event+1=');
});

/**
 * Fake Graph: the event as it is now, and success for every change.
 *
 * @param  array<string, mixed>  $event
 */
function fakeOutlookEvent(array $event = []): void
{
    Http::fake(function (Request $request) use ($event) {
        return $request->method() === 'GET'
            ? Http::response(outlookEvent($event))
            : Http::response(null, $request->method() === 'POST' ? 202 : 204);
    });
}

test('moving an appointment moves it in Outlook, in UTC', function () {
    fakeOutlookEvent();

    $this->actingAs($this->user)
        ->from(route('calendar'))
        ->patch(route('appointments.update'), [
            'id' => 'AAMkAD/event+1=',
            'starts_at' => '2027-01-06T13:00:00',
            'ends_at' => '2027-01-06T14:15:00',
            'last_modified' => '2027-01-01T10:00:00Z',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Appointment moved in Outlook.']);

    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH' && $request->url() === $this->eventUrl
        && $request['start'] === ['dateTime' => '2027-01-06T12:00:00', 'timeZone' => 'UTC']
        && $request['end'] === ['dateTime' => '2027-01-06T13:15:00', 'timeZone' => 'UTC']);
});

test('an appointment changed in Outlook since the calendar loaded is not moved', function () {
    fakeOutlookEvent(['lastModifiedDateTime' => '2027-01-05T08:00:00Z']);

    $this->actingAs($this->user)
        ->patch(route('appointments.update'), [
            'id' => 'AAMkAD/event+1=',
            'starts_at' => '2027-01-06T13:00:00',
            'ends_at' => '2027-01-06T14:00:00',
            'last_modified' => '2027-01-01T10:00:00Z',
        ])
        ->assertSessionHasErrors(['id' => 'This appointment was changed in Outlook. The calendar shows it as it is now.']);

    Http::assertNotSent(fn (Request $request) => $request->method() === 'PATCH');
});

test('a meeting organised by someone else cannot be moved', function () {
    fakeOutlookEvent(['isOrganizer' => false]);

    $this->actingAs($this->user)
        ->patch(route('appointments.update'), [
            'id' => 'AAMkAD/event+1=',
            'starts_at' => '2027-01-06T13:00:00',
            'ends_at' => '2027-01-06T14:00:00',
            'last_modified' => '2027-01-01T10:00:00Z',
        ])
        ->assertSessionHasErrors(['id' => 'Only the organiser can move this meeting.']);

    Http::assertNotSent(fn (Request $request) => $request->method() === 'PATCH');
});

test('moving an appointment is validated', function (array $input, string $field) {
    $this->actingAs($this->user)
        ->patch(route('appointments.update'), [
            'id' => 'AAMkAD/event+1=',
            'starts_at' => '2027-01-06T13:00:00',
            'ends_at' => '2027-01-06T14:00:00',
            'last_modified' => '2027-01-01T10:00:00Z',
            ...$input,
        ])
        ->assertSessionHasErrors($field);

    Http::assertNothingSent();
})->with([
    'no id' => [['id' => ''], 'id'],
    'end before start' => [['ends_at' => '2027-01-06T12:00:00'], 'ends_at'],
    'another time format' => [['starts_at' => '06-01-2027 13:00'], 'starts_at'],
]);

test('deleting your own appointment deletes it from Outlook', function () {
    fakeOutlookEvent();

    $this->actingAs($this->user)
        ->from(route('calendar'))
        ->delete(route('appointments.destroy'), ['id' => 'AAMkAD/event+1=', 'last_modified' => '2027-01-01T10:00:00Z'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Appointment deleted from Outlook.']);

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->url() === $this->eventUrl);
});

test('deleting a meeting organised by someone else declines it', function () {
    fakeOutlookEvent(['isOrganizer' => false]);

    $this->actingAs($this->user)
        ->delete(route('appointments.destroy'), ['id' => 'AAMkAD/event+1=', 'last_modified' => '2027-01-01T10:00:00Z'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Meeting declined.']);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->url() === $this->eventUrl.'/decline');
    Http::assertNotSent(fn (Request $request) => $request->method() === 'DELETE');
});

test('an Outlook error comes back as a message', function () {
    Http::fake(['graph.microsoft.com/*' => Http::response(['error' => ['code' => 'ErrorItemNotFound']], 404)]);

    $this->actingAs($this->user)
        ->delete(route('appointments.destroy'), ['id' => 'gone', 'last_modified' => '2027-01-01T10:00:00Z'])
        ->assertSessionHasErrors(['id' => 'This appointment no longer exists in Outlook.']);
});

test('only users with a connected Outlook calendar can change appointments', function () {
    $this->actingAs(User::factory()->create())
        ->delete(route('appointments.destroy'), ['id' => 'AAMkAD/event+1=', 'last_modified' => '2027-01-01T10:00:00Z'])
        ->assertNotFound();

    auth()->logout();

    $this->delete(route('appointments.destroy'), ['id' => 'x', 'last_modified' => 'x'])->assertRedirect(route('login'));
});
