import { router } from '@inertiajs/vue3';
import { dateLocale } from '@/lib/i18n';
import { dashboard } from '@/routes';

/**
 * Show the dashboard calendar from the given day (YYYY-MM-DD), or from today without one.
 * Only the calendar props reload, so the rest of the page keeps its state.
 */
export function visitCalendarDate(date?: string): void {
    router.visit(date ? dashboard({ query: { date } }) : dashboard(), {
        only: ['calendar', 'timeboxItems'],
        preserveScroll: true,
        preserveState: true,
    });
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
