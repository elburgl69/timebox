/** The dashboard calendar's window and the user's settings (DashboardController). */
export type CalendarConfig = {
    /** First visible day, YYYY-MM-DD. */
    start: string;
    previousStart: string;
    nextStart: string;
    dayCount: number;
    /** Weekdays to hide, 0 = Sunday. */
    hiddenDays: number[];
    /** The visible days, YYYY-MM-DD. */
    days: string[];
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
    focusItemId: number | null;
};

/** An open focus item in the dashboard's drawer panel. */
export type FocusItemSummary = {
    id: number;
    title: string;
    /** YYYY-MM-DD, or null without a due date. */
    dueAt: string | null;
    /** How many time boxes are planned for it. */
    plannedCount: number;
};

/** The timebox settings (requirement 5.7) as the settings pages edit them. */
export type TimeboxSettings = {
    new_item_minutes: number;
    calendar_interval_minutes: number;
    calendar_days: number;
    /** "HH:MM". */
    work_day_starts_at: string;
    work_day_ends_at: string;
    /** ISO weekdays, 1 = Monday. */
    workdays: number[];
    show_weekends: boolean;
};

/** The application-wide settings, with the new users' timebox settings prefixed "default_". */
export type ApplicationSettings = {
    require_two_factor: boolean;
    registration_open: boolean;
} & {
    [Key in keyof TimeboxSettings as `default_${Key}`]: TimeboxSettings[Key];
};
