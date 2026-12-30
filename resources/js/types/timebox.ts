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

/** The calendar page's window and the user's settings (CalendarController). */
export type CalendarConfig = {
    /** First day, YYYY-MM-DD. */
    start: string;
    /**
     * The user's number of days (consecutive, weekends included): the days loaded from `start`. The page shows as
     * many of them as fit the screen (daysThatFit()).
     */
    dayCount: number;
    intervalMinutes: number;
    newItemMinutes: number;
    /** A dropped focus item also ends no later than the end of the work day. */
    useAvailableTime: boolean;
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
    /** Whether the user can start and stop work on it: it is for a focus item whose log they write. */
    canWork: boolean;
    /** From when until when work on it can start, ISO 8601 with offset; null when the user can't work on it. */
    startableFrom: string | null;
    startableUntil: string | null;
    /** When work on it started, ISO 8601 with offset (a real moment, unlike start and end); null when not running. */
    startedAt: string | null;
    /** When its alarm goes, ISO 8601 with offset. */
    alarmAt: string | null;
    /** Whether the server has sent its alarm. */
    alarmSent: boolean;
};

/** Where work on a time box stands, for its button in the calendar (`workState()` in lib/calendar.ts). */
export type TimeboxWorkState = 'none' | 'startable' | 'running' | 'done';

/** A started time box whose alarm hasn't gone yet (the shared `timeboxAlarms` prop). */
export type TimeboxAlarm = {
    timeboxItemId: number;
    focusItemId: number | null;
    title: string;
    /** The day it is on, YYYY-MM-DD. */
    date: string;
    /** When the alarm goes, ISO 8601 with offset. */
    alarmAt: string | null;
};

/**
 * An Outlook appointment. Times are on the user's wall clock like time boxes ("YYYY-MM-DDTHH:MM:SS"),
 * or dates ("YYYY-MM-DD") for all-day appointments.
 */
export type Appointment = {
    /** The Microsoft Graph event id. */
    id: string;
    title: string;
    start: string;
    end: string;
    allDay: boolean;
    location: string | null;
    organizer: string | null;
    isOrganizer: boolean;
    isMeeting: boolean;
    /** Outlook's free/busy status: free, tentative, busy, oof, workingElsewhere or unknown. */
    showAs: string;
    webLink: string | null;
    /** When it last changed in Outlook; sent back so changes made since are noticed. */
    lastModified: string;
    canMove: boolean;
    /** Deleting deletes it (organiser) or declines it (meeting organised by someone else). */
    deleteAction: 'delete' | 'decline';
};

/** The Outlook appointments for the calendar's days, and how the connection is doing. */
export type AppointmentsStatus = {
    /** Whether Outlook can be connected on this server at all. */
    enabled: boolean;
    connected: boolean;
    needsReconnect: boolean;
    error: string | null;
    items: Appointment[];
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
    parentId: number | null;
    parentTitle: string | null;
    /** The user it is assigned to. */
    userId: number;
    /** "YYYY-MM-DD HH:mm", or null without a due date. */
    dueAt: string | null;
};

/** An entry in a focus item's log (requirement 3.2). */
export type FocusLogEntry = {
    id: number;
    /** "YYYY-MM-DD HH:mm", wall-clock. */
    loggedAt: string;
    log: string;
    userName: string;
};

/** A focus item's log as the Log tab of the focus item dialog loads it. */
export type FocusLog = {
    /** Only the user the focus item is assigned to adds entries; the user who delegated it only reads them. */
    canLog: boolean;
    /** The length of the user's latest time box for it that has started, or null without one. */
    plannedMinutes: number | null;
    /** Newest first. */
    entries: FocusLogEntry[];
};

/**
 * A focus item in the calendar page's drawer panel: the user's assigned and created focus items, as a tree
 * flattened depth first (see `lib/focusTree.ts`).
 */
export type FocusItemSummary = FocusItemDetails & {
    depth: number;
    /** The item it is shown under, or null at the top level; its parent may be one the user can't see. */
    treeParentId: number | null;
    hasChildren: boolean;
    assigneeName: string;
    /** Only the user's own focus items can be planned in their calendar. */
    isAssignedToMe: boolean;
    canEdit: boolean;
    /** Only the user who created a focus item may delete it. */
    canDelete: boolean;
    /** Delegated by the user to someone who hasn't accepted it yet. */
    isAwaitingAcceptance: boolean;
    /** Who declined it or gave it back, until the user assigns it again or closes it. */
    declinedByName: string | null;
    /** Delegated to the user, who may give it back to its creator. */
    canGiveBack: boolean;
};

/** A focus item delegated to the user that waits for them to accept or decline it. */
export type DelegatedFocusItem = {
    id: number;
    title: string;
    description: string | null;
    /** "YYYY-MM-DD HH:mm", or null. */
    dueAt: string | null;
    parentTitle: string | null;
    creatorName: string;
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
    /** The focus item a new focus item becomes a sub item of. */
    parent?: { id: number; title: string } | null;
    /** The tab the dialog opens on, for an existing focus item; the Focus item tab without one. */
    tab?: 'details' | 'log';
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
    /** IANA time zone Outlook appointments are shown in, e.g. "Europe/Amsterdam". */
    timezone: string;
    /** A dropped focus item also ends no later than the end of the work day. */
    use_available_time: boolean;
    /** The alarm of a started time box goes log_time_minutes before its end, to leave time for the log. */
    reserve_log_time: boolean;
    log_time_minutes: number;
};

/** The application-wide settings, with the new users' timebox settings prefixed "default_". */
export type ApplicationSettings = {
    require_two_factor: boolean;
    registration_open: boolean;
    /** How many days an invitation link works. */
    invitation_valid_days: number;
    /** The seat limit new organisations get; null is unlimited. */
    default_organisation_seat_limit: number | null;
} & {
    [Key in keyof TimeboxSettings as `default_${Key}`]: TimeboxSettings[Key];
};
