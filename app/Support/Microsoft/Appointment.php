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

use App\Http\Controllers\CalendarController;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

/**
 * An Outlook appointment as the calendar shows it, with its times on the user's wall clock.
 */
final readonly class Appointment
{
    public function __construct(
        public string $id,
        public string $title,
        public string $start,
        public string $end,
        public bool $allDay,
        public ?string $location,
        public ?string $organizer,
        public bool $isOrganizer,
        public bool $isMeeting,
        public string $showAs,
        public ?string $webLink,
        public string $lastModified,
    ) {}

    /**
     * An appointment from a Microsoft Graph event, whose times are in UTC, shown in the given time zone.
     * All-day appointments keep their dates: they are the same days in every time zone.
     *
     * @param  array<string, mixed>  $event
     */
    public static function fromGraph(array $event, string $timezone): self
    {
        $allDay = (bool) ($event['isAllDay'] ?? false);
        $isOrganizer = (bool) ($event['isOrganizer'] ?? false);

        $time = fn (string $field): string => $allDay
            ? substr((string) Arr::get($event, $field.'.dateTime'), 0, 10)
            : CarbonImmutable::parse((string) Arr::get($event, $field.'.dateTime'), 'UTC')
                ->setTimezone($timezone)
                ->format(CalendarController::DATETIME_FORMAT);

        return new self(
            id: (string) $event['id'],
            title: (string) ($event['subject'] ?? ''),
            start: $time('start'),
            end: $time('end'),
            allDay: $allDay,
            location: Arr::get($event, 'location.displayName') ?: null,
            organizer: Arr::get($event, 'organizer.emailAddress.name') ?: null,
            isOrganizer: $isOrganizer,
            isMeeting: ! $isOrganizer || ! empty($event['attendees']),
            showAs: (string) ($event['showAs'] ?? 'busy'),
            webLink: $event['webLink'] ?? null,
            lastModified: (string) ($event['lastModifiedDateTime'] ?? ''),
        );
    }

    /**
     * Only the organiser can move an appointment, and all-day appointments stay where they are for now.
     */
    public function canMove(): bool
    {
        return $this->isOrganizer && ! $this->allDay;
    }

    /**
     * What deleting does: the organiser deletes it (attendees get a cancellation); an invited user declines it.
     *
     * @return 'delete'|'decline'
     */
    public function deleteAction(): string
    {
        return $this->isOrganizer ? 'delete' : 'decline';
    }

    /**
     * The appointment for the calendar page.
     *
     * @return array{id: string, title: string, start: string, end: string, allDay: bool, location: string|null, organizer: string|null, isOrganizer: bool, isMeeting: bool, showAs: string, webLink: string|null, lastModified: string, canMove: bool, deleteAction: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'start' => $this->start,
            'end' => $this->end,
            'allDay' => $this->allDay,
            'location' => $this->location,
            'organizer' => $this->organizer,
            'isOrganizer' => $this->isOrganizer,
            'isMeeting' => $this->isMeeting,
            'showAs' => $this->showAs,
            'webLink' => $this->webLink,
            'lastModified' => $this->lastModified,
            'canMove' => $this->canMove(),
            'deleteAction' => $this->deleteAction(),
        ];
    }
}
