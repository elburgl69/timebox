import { router } from '@inertiajs/vue3';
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
 * The day the given number of days after a YYYY-MM-DD date, as YYYY-MM-DD.
 */
export function addDays(date: string, days: number): string {
    const day = new Date(`${date}T00:00:00Z`);
    day.setUTCDate(day.getUTCDate() + days);

    return day.toISOString().slice(0, 10);
}
