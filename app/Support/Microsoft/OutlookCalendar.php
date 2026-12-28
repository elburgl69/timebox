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

namespace App\Support\Microsoft;

use App\Models\CalendarConnection;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * A user's default Outlook calendar, through Microsoft Graph with their delegated token.
 * This is the only place the application talks to Graph; it refreshes the access token when needed.
 */
class OutlookCalendar
{
    /** The Microsoft Graph API the calendar is read and changed through. */
    private const string GRAPH_URL = 'https://graph.microsoft.com/v1.0';

    /**
     * The permissions asked for when connecting: sign-in, a refresh token, and the user's calendars.
     *
     * @var list<string>
     */
    public const array SCOPES = ['openid', 'profile', 'email', 'offline_access', 'User.Read', 'Calendars.ReadWrite'];

    /** The event fields the calendar needs. */
    private const string EVENT_FIELDS = 'id,subject,start,end,isAllDay,isCancelled,isOrganizer,showAs,type,location,organizer,attendees,webLink,lastModifiedDateTime';

    /** Refresh the access token when it expires within this many seconds. */
    private const int REFRESH_MARGIN_SECONDS = 300;

    /**
     * The default calendar of the Microsoft account behind this connection.
     *
     * @param  CalendarConnection  $connection  The user's connection, whose tokens the requests use and refresh.
     */
    public function __construct(private readonly CalendarConnection $connection) {}

    /**
     * The default calendar of the Microsoft account behind this connection, as in
     * `OutlookCalendar::for($user->calendarConnection)`.
     */
    public static function for(CalendarConnection $connection): self
    {
        return new self($connection);
    }

    /**
     * The appointments between two moments, occurrences of recurring series included, shown in the given time zone.
     *
     * @return list<Appointment>
     */
    public function appointments(CarbonImmutable $from, CarbonImmutable $to, string $timezone): array
    {
        $url = self::GRAPH_URL.'/me/calendarView';
        $query = [
            'startDateTime' => $from->utc()->format('Y-m-d\TH:i:s\Z'),
            'endDateTime' => $to->utc()->format('Y-m-d\TH:i:s\Z'),
            '$select' => self::EVENT_FIELDS,
            '$orderby' => 'start/dateTime',
            '$top' => 100,
        ];
        $appointments = [];

        while ($url !== null) {
            $response = $this->send(fn (PendingRequest $request) => $request->get($url, $query));

            foreach ($response->json('value', []) as $event) {
                if (! ($event['isCancelled'] ?? false)) {
                    $appointments[] = Appointment::fromGraph($event, $timezone);
                }
            }

            // The next page's link already holds the query. (Not json('@odata.nextLink'): that reads the dot as a path.)
            $url = $response->json()['@odata.nextLink'] ?? null;
            $query = [];
        }

        return $appointments;
    }

    /**
     * One appointment as it is now in Outlook.
     */
    public function find(string $id, string $timezone): Appointment
    {
        $response = $this->send(fn (PendingRequest $request) => $request->get($this->eventUrl($id), ['$select' => self::EVENT_FIELDS]));

        return Appointment::fromGraph($response->json(), $timezone);
    }

    /**
     * Move an appointment; for an occurrence of a recurring series, only that occurrence moves.
     */
    public function move(string $id, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $this->send(fn (PendingRequest $request) => $request->patch($this->eventUrl($id), [
            'start' => ['dateTime' => $start->utc()->format('Y-m-d\TH:i:s'), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => $end->utc()->format('Y-m-d\TH:i:s'), 'timeZone' => 'UTC'],
        ]));
    }

    /**
     * Delete an appointment the user organised; Outlook sends attendees a cancellation.
     */
    public function delete(string $id): void
    {
        $this->send(fn (PendingRequest $request) => $request->delete($this->eventUrl($id)));
    }

    /**
     * Decline a meeting someone else organised: it leaves the calendar and the organiser is told.
     */
    public function decline(string $id): void
    {
        $this->send(fn (PendingRequest $request) => $request->post($this->eventUrl($id).'/decline', ['sendResponse' => true]));
    }

    /**
     * The Graph address of one of the user's events. The id is encoded, because Graph ids contain `/`, `+` and `=`.
     */
    private function eventUrl(string $id): string
    {
        return self::GRAPH_URL.'/me/events/'.rawurlencode($id);
    }

    /**
     * Send a Graph request with a valid access token, and turn failures into messages for the user.
     *
     * @param  callable(PendingRequest): Response  $send
     */
    private function send(callable $send): Response
    {
        try {
            $response = $send(Http::withToken($this->accessToken())->acceptJson()->timeout(15));
        } catch (ConnectionException) {
            throw new OutlookCalendarException(__('Outlook could not be reached. Try again later.'));
        }

        if ($response->successful()) {
            return $response;
        }

        throw new OutlookCalendarException(match ($response->json('error.code')) {
            'ErrorItemNotFound' => __('This appointment no longer exists in Outlook.'),
            'ErrorOccurrenceCrossingBoundary' => __('A recurring appointment cannot be moved past another occurrence of the same series.'),
            default => __('Outlook could not be reached. Try again later.'),
        });
    }

    /**
     * The access token, refreshed first when it has (nearly) expired.
     */
    private function accessToken(): string
    {
        if ($this->connection->token_expires_at->isAfter(now()->addSeconds(self::REFRESH_MARGIN_SECONDS))) {
            return $this->connection->access_token;
        }

        if ($this->connection->refresh_token === null) {
            $this->expire();
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(15)->post($this->tokenUrl(), [
                'client_id' => config('services.microsoft.client_id'),
                'client_secret' => config('services.microsoft.client_secret'),
                'grant_type' => 'refresh_token',
                'refresh_token' => $this->connection->refresh_token,
                'scope' => implode(' ', self::SCOPES),
            ]);
        } catch (ConnectionException) {
            throw new OutlookCalendarException(__('Outlook could not be reached. Try again later.'));
        }

        if (in_array($response->json('error'), ['invalid_grant', 'interaction_required'], true)) {
            $this->expire();
        }

        if (! $response->successful()) {
            throw new OutlookCalendarException(__('Outlook could not be reached. Try again later.'));
        }

        $this->connection->update([
            'access_token' => $response->json('access_token'),
            // Microsoft usually sends a new refresh token; keep the old one when it doesn't.
            'refresh_token' => $response->json('refresh_token') ?? $this->connection->refresh_token,
            'token_expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600)),
            'needs_reconnect' => false,
        ]);

        return $this->connection->access_token;
    }

    /**
     * The link a Microsoft 365 administrator opens to allow Timebox for their whole organisation.
     * With the multitenant `common` app it names no tenant (`organizations`: the administrator's
     * own); `.default` asks for the permissions registered on the app. Microsoft then returns to
     * the callback with `admin_consent`.
     */
    public static function adminConsentUrl(): string
    {
        $tenant = (string) config('services.microsoft.tenant', 'common');

        if (in_array($tenant, ['common', 'organizations', 'consumers'], true)) {
            $tenant = 'organizations';
        }

        return 'https://login.microsoftonline.com/'.$tenant.'/v2.0/adminconsent?'.http_build_query([
            'client_id' => config('services.microsoft.client_id'),
            'scope' => 'https://graph.microsoft.com/.default',
            'redirect_uri' => config('services.microsoft.redirect'),
        ]);
    }

    /**
     * The token endpoint of the Microsoft identity platform for the configured tenant (`common` by default), where the
     * access token is refreshed.
     */
    private function tokenUrl(): string
    {
        return 'https://login.microsoftonline.com/'.config('services.microsoft.tenant', 'common').'/oauth2/v2.0/token';
    }

    /**
     * Mark the connection as needing to be connected again, and stop.
     */
    private function expire(): never
    {
        $this->connection->update(['needs_reconnect' => true]);

        throw new CalendarConnectionExpired(__('Your Outlook calendar has to be connected again.'));
    }
}
