<!--
  Timebox
  Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)

  This program is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published
  by the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.

  This program is distributed in the hope that it will be useful,
  but WITHOUT ANY WARRANTY; without even the implied warranty of
  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  GNU Affero General Public License for more details.

  You should have received a copy of the GNU Affero General Public License
  along with this program.  If not, see <https://www.gnu.org/licenses/>.
-->

<script setup lang="ts">
import type {
    CalendarOptions,
    DateSelectInfo,
    DatesSetInfo,
    DayHeaderInfo,
    EventClickInfo,
    EventDisplayInfo,
    EventDropInfo,
    EventInput,
    EventReceiveInfo,
    EventResizeDoneInfo,
    MountInfo,
} from '@fullcalendar/vue3';
import FullCalendar from '@fullcalendar/vue3';
import interactionPlugin from '@fullcalendar/vue3/interaction';
import dutchLocale from '@fullcalendar/vue3/locales/nl';
import formaThemePlugin from '@fullcalendar/vue3/themes/forma';
import timeGridPlugin from '@fullcalendar/vue3/timegrid';
import '@fullcalendar/vue3/skeleton.css';
import '@fullcalendar/vue3/themes/forma/theme.css';
import '@fullcalendar/vue3/themes/forma/palettes/blue.css';
import { router } from '@inertiajs/vue3';
import { Notify, useQuasar } from 'quasar';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useDayScroll } from '@/composables/useDayScroll';
import { useOffline } from '@/composables/useOffline';
import {
    addDays,
    availableEnd,
    earliest,
    freeEnd,
    reloadAppointments,
    visitCalendarDate,
    workState,
} from '@/lib/calendar';
import { __, locale } from '@/lib/i18n';
import { toUrl, visitLink } from '@/lib/utils';
import { update as updateAppointment } from '@/routes/appointments';
import { edit as editCalendarConnections } from '@/routes/calendar-connections';
import { store, update } from '@/routes/timebox-items';
import type {
    Appointment,
    AppointmentsStatus,
    CalendarConfig,
    CalendarSelection,
    TimeboxItem,
    TimeboxWorkState,
} from '@/types';

const props = defineProps<{
    /** The days loaded, and the user's timebox settings that shape them. */
    calendar: CalendarConfig;
    /** How many of those days to show from the start: as many as fit the screen (Calendar.vue). */
    visibleDayCount: number;
    /** The user's time boxes on those days. */
    timeboxItems: TimeboxItem[];
    /** The Outlook appointments; undefined while they are still being fetched. */
    appointments?: AppointmentsStatus;
}>();

const emit = defineEmits<{
    /** A block was selected: the mouse button was released after dragging over free slots. */
    select: [selection: CalendarSelection];
    /** A time box was double-clicked. */
    openItem: [item: TimeboxItem];
    /** An Outlook appointment was double-clicked. */
    openAppointment: [appointment: Appointment];
    /** The start button of a time box was clicked: work on it starts. */
    startWork: [item: TimeboxItem];
    /** The stop button of a running time box was clicked. */
    stopWork: [item: TimeboxItem];
}>();

/**
 * The clock the work buttons follow: a time box's start button appears shortly before it begins and goes when it ends,
 * and a running one shows as done once its alarm has gone. It ticks in the slot content, so the events themselves
 * aren't rendered again.
 */
const now = ref(new Date());
let clock: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    clock = setInterval(() => (now.value = new Date()), 30_000);
});

onBeforeUnmount(() => clearInterval(clock));

/** The time boxes by their event id. */
const timeboxItemsById = computed(
    () => new Map(props.timeboxItems.map((item) => [String(item.id), item])),
);

/** Where work stands on the time box an event shows; 'none' for appointments. */
function workStateOf(eventId: string): TimeboxWorkState {
    const item = timeboxItemsById.value.get(eventId);

    return item ? workState(item, now.value) : 'none';
}

/** Start or stop work on the time box an event shows, from its button. */
function toggleWork(eventId: string): void {
    const item = timeboxItemsById.value.get(eventId);

    if (!item || isReadOnly.value) {
        return;
    }

    if (workStateOf(eventId) === 'running') {
        emit('stopWork', item);
    } else {
        emit('startWork', item);
    }
}

/** Outlook appointments get ids of their own, so they never clash with time box ids. */
const APPOINTMENT_PREFIX = 'outlook:';

const appointmentItems = computed(() => props.appointments?.items ?? []);

const $q = useQuasar();
const title = ref('');
const calendarRef = ref<InstanceType<typeof FullCalendar> | null>(null);

/** Pass a selected block of free slots on, as wall-clock times. */
function selectBlock(info: DateSelectInfo): void {
    emit('select', {
        start: toWallClock(info.start),
        end: toWallClock(info.end),
    });
}

/**
 * FullCalendar has no double-click callback, so each event element carries its time box or
 * appointment id (`eventDidMount`) and double clicks are caught on the calendar's wrapper.
 */
function tagEventElement(info: EventDisplayInfo & { el: HTMLElement }): void {
    if (info.event.extendedProps.source === 'outlook') {
        info.el.dataset.appointmentId = info.event.extendedProps.appointmentId;
    } else {
        info.el.dataset.timeboxItemId = info.event.id;
    }
}

/**
 * The kind of pointer that last pressed the calendar ("mouse", "touch" or "pen"): on a touch screen a tap opens a time
 * box, with a mouse a double click does.
 */
let lastPointerType = '';

/** Remember what pressed the calendar, before FullCalendar reports the click. */
function rememberPointer(event: PointerEvent): void {
    lastPointerType = event.pointerType;
}

/**
 * On a touch screen a tap opens a time box or Outlook appointment, because a double tap is unreliable there (Safari
 * on an iPhone). FullCalendar only moves events on touch after a long press, so a tap is never a drag. With a mouse a
 * single click does nothing (the user's choice, 2026-12-23).
 */
function openTappedItem(info: EventClickInfo): void {
    if (lastPointerType === 'touch') {
        openItemOf(info.el);
    }
}

/** Open a time box or Outlook appointment that was double-clicked with a mouse; a tap has already opened it. */
function openDoubleClickedItem(event: MouseEvent): void {
    if (lastPointerType !== 'touch') {
        openItemOf(event.target as HTMLElement | null);
    }
}

/** Open the time box or Outlook appointment an element belongs to, found from the id on its event element. */
function openItemOf(target: HTMLElement | null): void {
    const element = target?.closest<HTMLElement>(
        '[data-timebox-item-id], [data-appointment-id]',
    );
    const appointment = appointmentItems.value.find(
        (candidate) => candidate.id === element?.dataset.appointmentId,
    );
    const item = props.timeboxItems.find(
        (candidate) => String(candidate.id) === element?.dataset.timeboxItemId,
    );

    if (appointment) {
        emit('openAppointment', appointment);
    } else if (item) {
        emit('openItem', item);
    }
}

/** Clear the selected block, once the dialog it opened has closed. */
function unselect(): void {
    calendarRef.value?.getApi().unselect();
}

defineExpose({ unselect });

/** Props reloaded after a time box is planned or moved. */
const reloadedProps = ['timeboxItems', 'focusItems'];

/**
 * The calendar runs in UTC, and the server stores wall-clock times without an offset,
 * so a Date's UTC fields are exactly the stored time.
 */
function toWallClock(date: Date | null): string {
    return date ? date.toISOString().slice(0, 19) : '';
}

/** Offline, or showing a copy kept for offline use: nothing can be planned, moved or resized. */
const { isOffline, isReadOnly } = useOffline();

const events = computed<EventInput[]>(() => [
    ...props.timeboxItems.map((item) => ({
        id: String(item.id),
        title: item.title,
        start: item.start,
        end: item.end,
        extendedProps: { focusItemId: item.focusItemId },
    })),
    // Outlook appointments: their own colour and a dashed edge, so they never look like time boxes.
    ...appointmentItems.value.map((appointment) => ({
        id: APPOINTMENT_PREFIX + appointment.id,
        title: appointment.title,
        start: appointment.start,
        end: appointment.end,
        allDay: appointment.allDay,
        startEditable: appointment.canMove && !isReadOnly.value,
        durationEditable: appointment.canMove && !isReadOnly.value,
        color: 'var(--timebox-calendar-appointment)',
        className: [
            'timebox-calendar__appointment',
            appointment.showAs === 'free'
                ? 'timebox-calendar__appointment--free'
                : '',
        ].join(' '),
        extendedProps: { source: 'outlook', appointmentId: appointment.id },
    })),
]);

/** Only show the all-day row when there are all-day appointments. */
const hasAllDayAppointments = computed(() =>
    appointmentItems.value.some((appointment) => appointment.allDay),
);

/**
 * Save a time box or Outlook appointment that was moved or resized. When the server refuses, it goes back to
 * where it was.
 */
function saveMovedEvent(info: EventDropInfo | EventResizeDoneInfo): void {
    if (info.event.extendedProps.source === 'outlook') {
        moveAppointment(info);

        return;
    }

    router.visit(update(Number(info.event.id)), {
        data: {
            starts_at: toWallClock(info.event.start),
            ends_at: toWallClock(info.event.end),
        },
        only: reloadedProps,
        preserveScroll: true,
        preserveState: true,
        onError: () => {
            info.revert();
            Notify.create({
                type: 'negative',
                message: __('The time box could not be moved.'),
            });
        },
    });
}

/** An Outlook appointment was dragged or resized: move it in Outlook. */
function moveAppointment(info: EventDropInfo | EventResizeDoneInfo): void {
    const appointment = appointmentItems.value.find(
        (candidate) => candidate.id === info.event.extendedProps.appointmentId,
    );

    if (!appointment) {
        info.revert();

        return;
    }

    router.visit(updateAppointment(), {
        data: {
            id: appointment.id,
            starts_at: toWallClock(info.event.start),
            ends_at: toWallClock(info.event.end),
            last_modified: appointment.lastModified,
        },
        only: ['appointments'],
        preserveScroll: true,
        preserveState: true,
        onError: (errors) => {
            info.revert();
            Notify.create({
                type: 'negative',
                message: errors.id ?? __('The appointment could not be moved.'),
            });
            // Show the appointment as it is in Outlook now.
            reloadAppointments();
        },
    });
}

/** The time already taken: planned time boxes and Outlook appointments (all-day ones aside). */
const busyPeriods = computed(() => [
    ...props.timeboxItems,
    ...appointmentItems.value.filter((appointment) => !appointment.allDay),
]);

/**
 * A focus item was dropped from the drawer panel: plan a time box for it. It gets the maximum
 * time box length from the settings (FullCalendar's default event duration), and ends earlier
 * when a time box or an appointment starts before then. With "Use available time" it also
 * ends no later than the end of the work day. Dropped on taken time, nothing is planned.
 * Once planned, a time box can still be resized past those limits.
 */
function planDroppedFocusItem(info: EventReceiveInfo): void {
    const start = toWallClock(info.event.start);
    const maximumEnd = toWallClock(info.event.end);
    const requestedEnd = props.calendar.useAvailableTime
        ? earliest(
              maximumEnd,
              availableEnd(
                  start,
                  props.calendar.workDayEndsAt,
                  props.calendar.workdays,
              ),
          )
        : maximumEnd;
    const end = freeEnd(start, requestedEnd, busyPeriods.value);

    if (!end) {
        info.event.remove();
        Notify.create({
            type: 'warning',
            message: __(
                'This time is already taken. Drop the focus item on free time.',
            ),
        });

        return;
    }

    info.event.setEnd(`${end}Z`);
    router.visit(store(), {
        data: {
            focus_item_id: info.event.extendedProps.focusItemId,
            starts_at: start,
            ends_at: end,
        },
        only: reloadedProps,
        preserveScroll: true,
        preserveState: true,
        // The reloaded timeboxItems contain the saved time box, so drop the temporary one.
        onSuccess: () => info.event.remove(),
        onError: () => {
            info.event.remove();
            Notify.create({
                type: 'negative',
                message: __('The focus item could not be planned.'),
            });
        },
    });
}

/**
 * Show the calendar from the given day (YYYY-MM-DD), or from today without one. A sideways scroll that is
 * still settling is dropped.
 */
function showPage(date?: string): void {
    dayScroll.cancel();
    pendingStart = null;
    visitCalendarDate(date);
}

/**
 * Scrolling sideways or swiping moves the calendar by days: it follows each step at once,
 * and the time boxes and Outlook appointments of the days it ends on load when the scrolling
 * stops. `pendingStart` is that day until it has loaded; not reactive, because the calendar
 * moves itself and only has to open there when it is re-created for the new days.
 */
let pendingStart: string | null = null;
const bodyRef = ref<HTMLElement | null>(null);

const dayScroll = useDayScroll({
    dayWidth: () => (bodyRef.value?.clientWidth ?? 700) / props.visibleDayCount,
    step: (days) => {
        pendingStart = addDays(pendingStart ?? props.calendar.start, days);
        calendarRef.value?.getApi().gotoDate(pendingStart);
    },
    settle: () => {
        if (pendingStart && pendingStart !== props.calendar.start) {
            visitCalendarDate(pendingStart);
        }
    },
});

/** The new days have loaded (or another date was picked): stop overriding the start day. */
watch(
    () => props.calendar.start,
    () => {
        if (!dayScroll.isPending()) {
            pendingStart = null;
        }
    },
);

const options = computed<CalendarOptions>(() => ({
    plugins: [formaThemePlugin, timeGridPlugin, interactionPlugin],
    initialView: 'timeboxWindow',
    views: {
        timeboxWindow: {
            type: 'timeGrid',
            dayCount: props.visibleDayCount,
        },
    },
    initialDate: pendingStart ?? props.calendar.start,
    timeZone: 'UTC',
    locales: [dutchLocale],
    locale: locale.value,
    colorScheme: $q.dark.isActive ? 'dark' : 'light',
    scopeClass: 'timebox-calendar',
    headerToolbar: false,
    height: '100%',
    allDaySlot: hasAllDayAppointments.value,
    allDayText: __('All day'),
    slotMinTime: '00:00',
    slotMaxTime: '24:00',
    scrollTime: props.calendar.workDayStartsAt,
    slotDuration: { minutes: props.calendar.intervalMinutes },
    // Label every row, so the calendar interval setting is visible.
    slotHeaderInterval: { minutes: props.calendar.intervalMinutes },
    snapDuration: { minutes: props.calendar.intervalMinutes },
    defaultTimedEventDuration: { minutes: props.calendar.newItemMinutes },
    // Days that aren't work days, and the hours outside the work day, are greyed out.
    businessHours: {
        daysOfWeek: props.calendar.workdays,
        startTime: props.calendar.workDayStartsAt,
        endTime: props.calendar.workDayEndsAt,
    },
    nonBusinessHoursClass: 'timebox-calendar__non-working',
    dayHeaderClass: ({ dow }: { dow: number }) =>
        props.calendar.workdays.includes(dow)
            ? ''
            : 'timebox-calendar__day-off',
    // A single day, on a phone, has room to write it out.
    dayHeaderFormat:
        props.visibleDayCount === 1
            ? { weekday: 'long', day: 'numeric', month: 'long' }
            : { weekday: 'short', day: 'numeric', month: 'short' },
    dayHeaderDidMount: ({ el }: MountInfo<DayHeaderInfo>) => {
        el.dataset.test = 'calendar-day';
    },
    slotHeaderFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    editable: !isReadOnly.value,
    droppable: !isReadOnly.value,
    // Selecting a block of free slots opens the focus item dialog for it.
    selectable: !isReadOnly.value,
    // Keep the block highlighted while the dialog is open; it is cleared when the dialog closes.
    unselectAuto: false,
    events: events.value,
    eventDrop: saveMovedEvent,
    eventResize: saveMovedEvent,
    // Only the user's own focus items can be planned in their calendar, not ones assigned to others.
    dropAccept: '.focus-draggable--mine',
    eventReceive: planDroppedFocusItem,
    select: selectBlock,
    eventDidMount: tagEventElement,
    eventClick: openTappedItem,
    datesSet: (info: DatesSetInfo) => {
        title.value = info.view.title;
    },
}));
</script>

<template>
    <div
        class="timebox-calendar column no-wrap full-height"
        :data-color-scheme="$q.dark.isActive ? 'dark' : 'light'"
    >
        <!-- On a phone one row: the title shortens, and the Outlook legend and labels give way. -->
        <div
            :class="[
                'row items-center q-gutter-x-sm q-pa-sm',
                { 'no-wrap': $q.screen.xs },
            ]"
        >
            <q-btn
                flat
                round
                dense
                icon="chevron_left"
                :aria-label="__('Previous days')"
                data-test="calendar-previous"
                @click="showPage(addDays(calendar.start, -visibleDayCount))"
            />
            <q-btn
                outline
                dense
                no-caps
                color="primary"
                :label="__('Today')"
                class="q-px-sm"
                data-test="calendar-today"
                @click="showPage()"
            />
            <q-btn
                flat
                round
                dense
                icon="chevron_right"
                :aria-label="__('Next days')"
                data-test="calendar-next"
                @click="showPage(addDays(calendar.start, visibleDayCount))"
            />
            <div
                :class="[
                    'timebox-calendar__title ellipsis',
                    $q.screen.xs ? 'text-subtitle2' : 'text-subtitle1 q-ml-md',
                ]"
                data-test="calendar-title"
            >
                {{ title }}
            </div>

            <q-space />

            <!-- Outlook: still loading, not connected, needs reconnecting, failing, or a legend. -->
            <div
                class="row items-center q-gutter-x-sm"
                data-test="outlook-status"
            >
                <q-spinner-dots
                    v-if="!appointments"
                    color="grey-6"
                    size="sm"
                    :aria-label="__('Loading Outlook appointments')"
                />
                <template v-else-if="appointments.enabled">
                    <q-btn
                        v-if="!appointments.connected"
                        flat
                        dense
                        no-caps
                        color="primary"
                        icon="event"
                        :label="
                            $q.screen.xs
                                ? undefined
                                : __('Show Outlook appointments')
                        "
                        :aria-label="__('Show Outlook appointments')"
                        :href="toUrl(editCalendarConnections())"
                        data-test="outlook-connect"
                        @click="
                            (event: Event) =>
                                visitLink(event, editCalendarConnections())
                        "
                    >
                        <q-tooltip v-if="$q.screen.xs">{{
                            __('Show Outlook appointments')
                        }}</q-tooltip>
                    </q-btn>
                    <q-btn
                        v-else-if="appointments.needsReconnect"
                        flat
                        dense
                        no-caps
                        color="warning"
                        icon="warning"
                        :label="
                            $q.screen.xs
                                ? undefined
                                : __('Connect Outlook again')
                        "
                        :aria-label="__('Connect Outlook again')"
                        :href="toUrl(editCalendarConnections())"
                        data-test="outlook-reconnect"
                        @click="
                            (event: Event) =>
                                visitLink(event, editCalendarConnections())
                        "
                    >
                        <q-tooltip v-if="$q.screen.xs">{{
                            __('Connect Outlook again')
                        }}</q-tooltip>
                    </q-btn>
                    <template v-else>
                        <template v-if="appointments.error">
                            <q-icon
                                v-if="$q.screen.xs"
                                name="error"
                                color="negative"
                                size="sm"
                                :aria-label="appointments.error"
                                data-test="outlook-error"
                            >
                                <q-tooltip>{{ appointments.error }}</q-tooltip>
                            </q-icon>
                            <span
                                v-else
                                class="text-caption text-negative"
                                data-test="outlook-error"
                                >{{ appointments.error }}</span
                            >
                        </template>
                        <template v-if="!$q.screen.xs">
                            <span class="timebox-calendar__legend">
                                <span
                                    class="timebox-calendar__swatch timebox-calendar__swatch--timebox"
                                />{{ __('Time box') }}
                            </span>
                            <span class="timebox-calendar__legend">
                                <span
                                    class="timebox-calendar__swatch timebox-calendar__swatch--appointment"
                                />{{ __('Outlook') }}
                            </span>
                        </template>
                        <q-btn
                            flat
                            round
                            dense
                            size="sm"
                            icon="refresh"
                            :disable="isOffline"
                            :aria-label="__('Refresh Outlook appointments')"
                            data-test="outlook-refresh"
                            @click="reloadAppointments()"
                        >
                            <q-tooltip>{{
                                __('Refresh Outlook appointments')
                            }}</q-tooltip>
                        </q-btn>
                    </template>
                </template>
            </div>
        </div>

        <div
            ref="bodyRef"
            class="col timebox-calendar__body"
            data-test="calendar-body"
            @pointerdown="rememberPointer"
            @dblclick="openDoubleClickedItem"
            @wheel="dayScroll.onWheel"
            @touchstart.passive="dayScroll.onTouchStart"
            @touchend.passive="dayScroll.onTouchEnd"
        >
            <!-- Re-created when paging or when the screen fits another number of days, so it opens at the new start date. -->
            <FullCalendar
                ref="calendarRef"
                :key="`${calendar.start}-${visibleDayCount}-${locale}`"
                :options="options"
            >
                <!-- FullCalendar's own time and title, plus a time box's start or stop button in its bottom right corner. -->
                <template #eventContent="arg">
                    <div
                        :class="[
                            'timebox-calendar__event-content',
                            `timebox-calendar__event-content--${workStateOf(arg.event.id)}`,
                        ]"
                    >
                        <div v-if="arg.timeText" :class="arg.timeClass">
                            {{ arg.timeText }}
                        </div>
                        <div :class="arg.titleClass">{{ arg.event.title }}</div>
                        <!-- The button keeps its presses from FullCalendar, so it doesn't drag or open the time box. -->
                        <q-btn
                            v-if="
                                ['startable', 'running'].includes(
                                    workStateOf(arg.event.id),
                                )
                            "
                            round
                            dense
                            unelevated
                            size="sm"
                            color="white"
                            text-color="primary"
                            class="timebox-calendar__work"
                            :icon="
                                workStateOf(arg.event.id) === 'running'
                                    ? 'stop'
                                    : 'play_arrow'
                            "
                            :disable="isReadOnly"
                            :aria-label="
                                workStateOf(arg.event.id) === 'running'
                                    ? __('Stop working')
                                    : __('Start working')
                            "
                            :data-test="
                                workStateOf(arg.event.id) === 'running'
                                    ? 'timebox-stop'
                                    : 'timebox-start'
                            "
                            @pointerdown.stop
                            @mousedown.stop
                            @touchstart.stop
                            @dblclick.stop
                            @click.stop="toggleWork(arg.event.id)"
                        >
                            <q-tooltip>{{
                                workStateOf(arg.event.id) === 'running'
                                    ? __('Stop working')
                                    : __('Start working')
                            }}</q-tooltip>
                        </q-btn>
                        <q-icon
                            v-else-if="workStateOf(arg.event.id) === 'done'"
                            name="task_alt"
                            size="xs"
                            class="timebox-calendar__work"
                            :aria-label="__('Worked on')"
                            data-test="timebox-worked"
                        />
                    </div>
                </template>
            </FullCalendar>
        </div>
    </div>
</template>

<style lang="scss">
/*
 * Not scoped: FullCalendar renders its own elements, which scoped styles can't reach.
 * The stock "forma" theme, with its palette pointed at the Quasar brand colours.
 */
.timebox-calendar {
    --fc-forma-primary: var(--q-primary);
    --fc-forma-primary-over: var(--q-primary);
    --fc-forma-primary-down: var(--q-primary);
    --fc-forma-event: var(--q-primary);
    --fc-forma-background-event: var(--q-primary);
    --fc-forma-highlight: color-mix(in srgb, var(--q-primary) 30%, transparent);
}

.timebox-calendar[data-color-scheme='dark'] {
    --fc-forma-background: var(--q-dark);
}

/* Outlook appointments: blue-grey, so they read as ordinary appointments next to the time boxes. */
.timebox-calendar {
    --timebox-calendar-appointment: #{$blue-grey-5};
}

.timebox-calendar[data-color-scheme='dark'] {
    --timebox-calendar-appointment: #{$blue-grey-4};
}

.timebox-calendar__appointment {
    border-left: 3px dashed var(--timebox-calendar-appointment) !important;
}

/* Appointments marked "free" in Outlook don't block time. */
.timebox-calendar__appointment--free {
    opacity: 0.6;
}

/*
 * A time box's start or stop button sits in its bottom right corner. The extra class beats QBtn's own
 * `position: relative`, which otherwise wins when Quasar's styles load after these (the Vite dev server).
 */
.timebox-calendar__event-content {
    position: relative;
    min-height: 100%;
}

.timebox-calendar__event-content .timebox-calendar__work {
    position: absolute;
    bottom: 2px;
    right: 2px;
}

/* Work in progress: a pulsing ring around the stop button. */
.timebox-calendar__event-content--running .timebox-calendar__work {
    animation: timebox-calendar-pulse 2s ease-in-out infinite;
}

@keyframes timebox-calendar-pulse {
    0%,
    100% {
        box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.8);
    }

    50% {
        box-shadow: 0 0 0 5px rgba(255, 255, 255, 0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .timebox-calendar__event-content--running .timebox-calendar__work {
        animation: none;
        outline: 2px solid white;
    }
}

/* The title gives way on a narrow screen, with an ellipsis. */
.timebox-calendar__title {
    min-width: 0;
}

.timebox-calendar__legend {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.75rem;
}

.timebox-calendar__swatch {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 2px;
}

.timebox-calendar__swatch--timebox {
    background: var(--q-primary);
}

.timebox-calendar__swatch--appointment {
    background: var(--timebox-calendar-appointment);
}

.timebox-calendar__body {
    min-height: 0;
}

/* Translucent, so the slot lines stay visible underneath. */
.timebox-calendar__non-working {
    background: rgba(128, 128, 128, 0.16);
}

.timebox-calendar__day-off {
    background: rgba(128, 128, 128, 0.16);
    color: var(--q-grey-7, #757575);
}

.timebox-calendar[data-color-scheme='dark'] .timebox-calendar__non-working,
.timebox-calendar[data-color-scheme='dark'] .timebox-calendar__day-off {
    background: rgba(255, 255, 255, 0.07);
}
</style>
