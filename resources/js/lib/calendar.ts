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
import type { TimeboxItem, TimeboxWorkState } from '@/types';

/**
 * Show the calendar page from the given day. Only the calendar props reload, so the rest of the page keeps its
 * state.
 *
 * @param date - The first day to show, as YYYY-MM-DD; today when left out.
 */
export function visitCalendarDate(date?: string): void {
    router.visit(date ? calendar({ query: { date } }) : calendar(), {
        only: ['calendar', 'timeboxItems', 'appointments'],
        preserveScroll: true,
        preserveState: true,
    });
}

/**
 * A day a number of days after another.
 *
 * @param date - The day as YYYY-MM-DD.
 * @param days - How many days later; negative for earlier.
 * @returns The day as YYYY-MM-DD.
 */
export function addDays(date: string, days: number): string {
    const moved = new Date(`${date}T00:00:00Z`);
    moved.setUTCDate(moved.getUTCDate() + days);

    return moved.toISOString().slice(0, 10);
}

/**
 * Consecutive days from a day.
 *
 * @param start - The first day, as YYYY-MM-DD.
 * @param count - How many days.
 * @returns The days as YYYY-MM-DD, in order.
 */
export function daysFrom(start: string, count: number): string[] {
    return Array.from({ length: count }, (_, offset) => addDays(start, offset));
}

/**
 * The most days that fit the screen side by side: 1 on a phone (narrower than 600px), 3 on a tablet (narrower than
 * 1024px), otherwise all 7. The calendar shows this many of the user's days at most (Quasar's breakpoints).
 *
 * @param screen - Quasar's screen plugin, or anything with its `lt.sm` and `lt.md`.
 */
export function daysThatFit(screen: {
    lt: { sm: boolean; md: boolean };
}): number {
    if (screen.lt.sm) {
        return 1;
    }

    return screen.lt.md ? 3 : 7;
}

/** Fetch the Outlook appointments again, e.g. after a change or when asked to refresh. */
export function reloadAppointments(): void {
    router.reload({ only: ['appointments'] });
}

/**
 * The latest a time box dropped at `start` may end with "Use available time" on: the end of the work day, or
 * midnight when it is dropped after the work day or on a day off. It never lasts longer than the maximum time
 * box length, and freeEnd() then shortens it to the next time box or appointment.
 *
 * @param start - Where the time box was dropped, as a wall-clock time (YYYY-MM-DDTHH:MM:SS).
 * @param workDayEndsAt - The end of the user's work day, as HH:MM.
 * @param workdays - The user's work days in FullCalendar numbering (0 = Sunday).
 * @returns The latest end, as a wall-clock time.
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

/**
 * The earlier of two wall-clock times (YYYY-MM-DDTHH:MM:SS).
 *
 * @param first - A wall-clock time.
 * @param second - Another wall-clock time.
 */
export function earliest(first: string, second: string): string {
    return first < second ? first : second;
}

/**
 * Where a time box that starts at `start` can end: at `requestedEnd`, or earlier, where the first busy period
 * after `start` begins. All times are wall-clock values (YYYY-MM-DDTHH:MM:SS), which compare as strings.
 *
 * @param start - The start of the time box.
 * @param requestedEnd - The end it would have without anything in the way.
 * @param busy - The other time boxes and the appointments that aren't all-day.
 * @returns The end, or null when `start` itself falls in a busy period.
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
 * A time box's day and times in the current language. Wall-clock times are stored as UTC, so they are formatted
 * in UTC.
 *
 * @param start - The start, as a wall-clock time (YYYY-MM-DDTHH:MM:SS).
 * @param end - The end, on the same day.
 * @returns Like "Wednesday 6 January, 09:00 – 10:30".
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

/**
 * A number of minutes written out in the current language.
 *
 * @param minutes - The duration in minutes.
 * @returns Like "1 hour 30 minutes", "45 minutes" or "2 hours".
 */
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

/**
 * Whether a wall-clock time is now or earlier, on the browser's clock.
 *
 * @param start - The time, as YYYY-MM-DDTHH:MM:SS.
 */
export function hasStarted(start: string): boolean {
    return start <= date.formatDate(new Date(), 'YYYY-MM-DDTHH:mm:ss');
}

/**
 * Where work on a time box stands: it can't be worked on, can be started (from shortly before it begins until it
 * ends), runs, or its alarm has gone. The server gives the moments, so the browser's time zone doesn't matter.
 *
 * @param item - The time box.
 * @param now - The current moment.
 */
export function workState(item: TimeboxItem, now: Date): TimeboxWorkState {
    if (!item.canWork) {
        return 'none';
    }

    if (item.startedAt) {
        const alarmGone =
            item.alarmSent ||
            (item.alarmAt !== null && new Date(item.alarmAt) <= now);

        return alarmGone ? 'done' : 'running';
    }

    return item.startableFrom &&
        item.startableUntil &&
        new Date(item.startableFrom) <= now &&
        now < new Date(item.startableUntil)
        ? 'startable'
        : 'none';
}

/**
 * The minutes between two wall-clock times (YYYY-MM-DDTHH:MM:SS).
 *
 * @param start - The earlier time.
 * @param end - The later time.
 * @returns The minutes, rounded; negative when `end` is earlier.
 */
export function minutesBetween(start: string, end: string): number {
    return Math.round(
        (Date.parse(`${end}Z`) - Date.parse(`${start}Z`)) / 60_000,
    );
}

/**
 * A moment written out in the current language, formatted in UTC like formatTimeRange().
 *
 * @param moment - A wall-clock time as YYYY-MM-DD HH:mm, as the log entries have them.
 * @returns Like "Wed 6 Jan 2027, 14:30".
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
