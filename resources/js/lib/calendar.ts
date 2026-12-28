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

import { router } from '@inertiajs/vue3';
import { date } from 'quasar';
import { __, dateLocale } from '@/lib/i18n';
import { calendar } from '@/routes';

/**
 * Show the calendar page from the given day (YYYY-MM-DD), or from today without one.
 * Only the calendar props reload, so the rest of the page keeps its state.
 */
export function visitCalendarDate(date?: string): void {
    router.visit(date ? calendar({ query: { date } }) : calendar(), {
        only: ['calendar', 'timeboxItems', 'appointments'],
        preserveScroll: true,
        preserveState: true,
    });
}

/** The day (YYYY-MM-DD) `days` days after `date`, or before it for a negative number. */
export function addDays(date: string, days: number): string {
    const moved = new Date(`${date}T00:00:00Z`);
    moved.setUTCDate(moved.getUTCDate() + days);

    return moved.toISOString().slice(0, 10);
}

/** Fetch the Outlook appointments again, e.g. after a change or when asked to refresh. */
export function reloadAppointments(): void {
    router.reload({ only: ['appointments'] });
}

/**
 * The latest a time box dropped at `start` may end with "Use available time" on: the end of
 * the work day, or midnight when it is dropped after the work day or on a day off (`workdays`
 * in FullCalendar numbering, 0 = Sunday). It never lasts longer than the maximum time box
 * length, and freeEnd() then shortens it to the next time box or appointment.
 */
export function availableEnd(
    start: string,
    workDayEndsAt: string,
    workdays: number[],
): string {
    const day = start.slice(0, 10);
    const workDayEnd = `${day}T${workDayEndsAt}:00`;
    const weekday = new Date(`${day}T00:00:00Z`).getUTCDay();

    if (workdays.includes(weekday) && start < workDayEnd) {
        return workDayEnd;
    }

    return `${addDays(day, 1)}T00:00:00`;
}

/** The earlier of two wall-clock times ("YYYY-MM-DDTHH:MM:SS"). */
export function earliest(first: string, second: string): string {
    return first < second ? first : second;
}

/**
 * Where a time box that starts at `start` can end: at `requestedEnd`, or earlier, where the
 * first busy period after `start` begins. Null when `start` itself falls in a busy period.
 * All times are wall-clock values ("YYYY-MM-DDTHH:MM:SS"), which compare as strings.
 */
export function freeEnd(
    start: string,
    requestedEnd: string,
    busy: { start: string; end: string }[],
): string | null {
    let end = requestedEnd;

    for (const period of busy) {
        if (period.start <= start && start < period.end) {
            return null;
        }

        if (start < period.start && period.start < end) {
            end = period.start;
        }
    }

    return end;
}

/**
 * A time box's day and times, e.g. "Wednesday 6 January, 09:00 – 10:30". Times are
 * wall-clock values ("YYYY-MM-DDTHH:MM:SS") stored as UTC, so they are formatted in UTC.
 */
export function formatTimeRange(start: string, end: string): string {
    const startDate = new Date(`${start}Z`);
    const endDate = new Date(`${end}Z`);
    const time: Intl.DateTimeFormatOptions = {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: 'UTC',
    };
    const day = startDate.toLocaleDateString(dateLocale(), {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        timeZone: 'UTC',
    });

    return `${day}, ${startDate.toLocaleTimeString(dateLocale(), time)} – ${endDate.toLocaleTimeString(dateLocale(), time)}`;
}

/** A number of minutes as "1 hour 30 minutes", "45 minutes" or "2 hours". */
export function formatDuration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    const minutesLabel = __(':count minutes', { count: rest });

    if (hours === 0) {
        return minutesLabel;
    }

    const hoursLabel =
        hours === 1 ? __('1 hour') : __(':count hours', { count: hours });

    return rest === 0 ? hoursLabel : `${hoursLabel} ${minutesLabel}`;
}

/** Whether a wall-clock time ("YYYY-MM-DDTHH:MM:SS") is now or earlier, on the browser's clock. */
export function hasStarted(start: string): boolean {
    return start <= date.formatDate(new Date(), 'YYYY-MM-DDTHH:mm:ss');
}

/** The minutes between two wall-clock times ("YYYY-MM-DDTHH:MM:SS"). */
export function minutesBetween(start: string, end: string): number {
    return Math.round(
        (Date.parse(`${end}Z`) - Date.parse(`${start}Z`)) / 60_000,
    );
}

/**
 * A moment ("YYYY-MM-DD HH:mm", wall-clock) as "Wed 6 Jan 2027, 14:30", formatted in UTC like formatTimeRange().
 */
export function formatMoment(moment: string): string {
    const value = new Date(`${moment.replace(' ', 'T')}:00Z`);

    return value.toLocaleString(dateLocale(), {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: 'UTC',
    });
}
