/** The dashboard calendar's window and the user's settings (DashboardController). */
export type CalendarConfig = {
    /** First visible day, YYYY-MM-DD. */
    start: string;
    previousStart: string;
    nextStart: string;
    dayCount: number;
    /** Weekdays to hide, 0 = Sunday. */
    hiddenDays: number[];
    intervalMinutes: number;
    newItemMinutes: number;
    /** "HH:MM". */
    workDayStartsAt: string;
    workDayEndsAt: string;
    /** Work days, 0 = Sunday. */
    workdays: number[];
};

/** A time box in the calendar; times are wall-clock "YYYY-MM-DDTHH:MM:SS" without an offset. */
export type TimeboxItem = {
    id: number;
    title: string;
    description: string | null;
    start: string;
    end: string;
    todoItemId: number | null;
};

/** An open to-do in the dashboard's drawer panel. */
export type TodoItemSummary = {
    id: number;
    title: string;
    /** YYYY-MM-DD, or null without a due date. */
    dueAt: string | null;
    /** How many time boxes are planned for it. */
    plannedCount: number;
};
