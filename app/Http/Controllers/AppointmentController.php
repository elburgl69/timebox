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

namespace App\Http\Controllers;

use App\Http\Requests\DestroyAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\CalendarConnection;
use App\Models\User;
use App\Support\Microsoft\Appointment;
use App\Support\Microsoft\OutlookCalendar;
use App\Support\Microsoft\OutlookCalendarException;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Moves and deletes the user's Outlook appointments from the calendar page. Every change goes straight
 * to Outlook; nothing is stored here. Problems come back as an error on "id", which the page shows.
 */
class AppointmentController extends Controller
{
    /**
     * Move an appointment the user organised to the times it was dragged to, in the user's time zone.
     */
    public function update(UpdateAppointmentRequest $request): RedirectResponse
    {
        [$calendar, $timezone] = $this->calendar($request);

        $this->tryOutlook(function () use ($request, $calendar, $timezone): void {
            $appointment = $this->unchangedAppointment($calendar, $request, $timezone);

            if (! $appointment->isOrganizer) {
                throw ValidationException::withMessages(['id' => __('Only the organiser can move this meeting.')]);
            }

            $calendar->move(
                $appointment->id,
                CarbonImmutable::createFromFormat(CalendarController::DATETIME_FORMAT, $request->string('starts_at')->value(), $timezone),
                CarbonImmutable::createFromFormat(CalendarController::DATETIME_FORMAT, $request->string('ends_at')->value(), $timezone),
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment moved in Outlook.')]);

        return back();
    }

    /**
     * Delete an appointment the user organised, or decline a meeting someone else organised.
     * Which one is decided by Outlook's answer, not by what the page sent.
     */
    public function destroy(DestroyAppointmentRequest $request): RedirectResponse
    {
        [$calendar, $timezone] = $this->calendar($request);

        $declined = false;

        $this->tryOutlook(function () use ($request, $calendar, $timezone, &$declined): void {
            $appointment = $this->unchangedAppointment($calendar, $request, $timezone);

            if ($appointment->deleteAction() === 'decline') {
                $calendar->decline($appointment->id);
                $declined = true;
            } else {
                $calendar->delete($appointment->id);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $declined ? __('Meeting declined.') : __('Appointment deleted from Outlook.'),
        ]);

        return back();
    }

    /**
     * The user's Outlook calendar and time zone; without a connected calendar there is nothing to change.
     *
     * @return array{OutlookCalendar, string}
     */
    private function calendar(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();
        $connection = $user->calendarConnection;

        abort_unless(CalendarConnection::microsoftIsConfigured() && $connection !== null, 404);

        return [OutlookCalendar::for($connection), $user->timeboxSettings()->timezone];
    }

    /**
     * The appointment as it is in Outlook now, provided nobody changed it since the calendar loaded it.
     */
    private function unchangedAppointment(OutlookCalendar $calendar, Request $request, string $timezone): Appointment
    {
        $appointment = $calendar->find($request->string('id')->value(), $timezone);

        if ($appointment->lastModified !== $request->string('last_modified')->value()) {
            throw ValidationException::withMessages(['id' => __('This appointment was changed in Outlook. The calendar shows it as it is now.')]);
        }

        return $appointment;
    }

    /**
     * Run a change in Outlook, turning an Outlook failure into an error message for the page.
     */
    private function tryOutlook(callable $change): void
    {
        try {
            $change();
        } catch (OutlookCalendarException $exception) {
            throw ValidationException::withMessages(['id' => $exception->getMessage()]);
        }
    }
}
