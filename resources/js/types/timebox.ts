/** The dashboard calendar's window and the user's settings (DashboardController). */
export type CalendarConfig = {
    /** First visible day, YYYY-MM-DD. */
    start: string;
    previousStart: string;
    nextStart: string;
    dayCount: number;
    /** The days shown, YYYY-MM-DD (consecutive, weekends included). */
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
    /** The focus item it was planned for, as the focus item dialog edits it. */
    focusItem: FocusItemDetails | null;
};

/** The statuses a focus item can have (requirement 2.2). */
export type FocusStatus =
    'open' | 'on_hold' | 'awaiting_external_input' | 'closed';

/** A focus item as the focus item dialog edits it (requirement 2.2). */
export type FocusItemDetails = {
    id: number;
    title: string;
    description: string | null;
    status: FocusStatus;
    isGroup: boolean;
    parentId: number | null;
    parentTitle: string | null;
    /** The user it is assigned to. */
    userId: number;
    /** "YYYY-MM-DD HH:mm", or null without a due date. */
    dueAt: string | null;
};

/** An open focus item in the dashboard's drawer panel. */
export type FocusItemSummary = FocusItemDetails & {
    /** How many time boxes are planned for it. */
    plannedCount: number;
};

/** A user a focus item can be assigned to. */
export type Assignee = {
    id: number;
    name: string;
};

/** A focus item status with its name in the current language. */
export type FocusStatusOption = {
    value: FocusStatus;
    label: string;
};

/** A block selected in the calendar; wall-clock "YYYY-MM-DDTHH:MM:SS". */
export type CalendarSelection = {
    start: string;
    end: string;
};

/** What the focus item dialog was opened for: one of these is set, or none for a plain new focus item. */
export type FocusItemDialogTarget = {
    /** The focus item to edit. */
    focusItem?: FocusItemDetails | null;
    /** The time box it was opened from (double click); without a focus item, the new one is linked to it. */
    timeboxItem?: TimeboxItem | null;
    /** The block selected in the calendar, which gets a time box for the new focus item. */
    selection?: CalendarSelection | null;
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
};

/** The application-wide settings, with the new users' timebox settings prefixed "default_". */
export type ApplicationSettings = {
    require_two_factor: boolean;
    registration_open: boolean;
} & {
    [Key in keyof TimeboxSettings as `default_${Key}`]: TimeboxSettings[Key];
};
