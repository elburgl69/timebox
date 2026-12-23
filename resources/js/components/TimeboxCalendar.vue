<script setup lang="ts">
import type {
    CalendarOptions,
    DatesSetInfo,
    EventClickInfo,
    EventDropInfo,
    EventInput,
    EventReceiveInfo,
    EventResizeDoneInfo,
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
import { computed, ref } from 'vue';
import TimeboxItemDialog from '@/components/TimeboxItemDialog.vue';
import { visitCalendarDate } from '@/lib/calendar';
import { __, locale } from '@/lib/i18n';
import { store, update } from '@/routes/timebox-items';
import type { CalendarConfig, TimeboxItem } from '@/types';

const props = defineProps<{
    calendar: CalendarConfig;
    timeboxItems: TimeboxItem[];
}>();

const $q = useQuasar();
const title = ref('');

/** The time box being edited in the dialog. */
const selectedItem = ref<TimeboxItem | null>(null);
const isDialogOpen = ref(false);

function openItem(info: EventClickInfo): void {
    selectedItem.value =
        props.timeboxItems.find((item) => String(item.id) === info.event.id) ??
        null;
    isDialogOpen.value = selectedItem.value !== null;
}

/** Props reloaded after a time box is planned or moved. */
const reloadedProps = ['timeboxItems', 'focusItems'];

/**
 * The calendar runs in UTC, and the server stores wall-clock times without an offset,
 * so a Date's UTC fields are exactly the stored time.
 */
function toWallClock(date: Date | null): string {
    return date ? date.toISOString().slice(0, 19) : '';
}

const events = computed<EventInput[]>(() =>
    props.timeboxItems.map((item) => ({
        id: String(item.id),
        title: item.title,
        start: item.start,
        end: item.end,
        extendedProps: { focusItemId: item.focusItemId },
    })),
);

function saveMovedEvent(info: EventDropInfo | EventResizeDoneInfo): void {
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

/** A focus item was dropped from the drawer panel: plan a time box for it. */
function planDroppedFocusItem(info: EventReceiveInfo): void {
    router.visit(store(), {
        data: {
            focus_item_id: info.event.extendedProps.focusItemId,
            starts_at: toWallClock(info.event.start),
            ends_at: toWallClock(info.event.end),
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

function showPage(date?: string): void {
    visitCalendarDate(date);
}

const options = computed<CalendarOptions>(() => ({
    plugins: [formaThemePlugin, timeGridPlugin, interactionPlugin],
    initialView: 'timeboxWindow',
    views: {
        timeboxWindow: {
            type: 'timeGrid',
            dayCount: props.calendar.dayCount,
        },
    },
    initialDate: props.calendar.start,
    timeZone: 'UTC',
    locales: [dutchLocale],
    locale: locale.value,
    colorScheme: $q.dark.isActive ? 'dark' : 'light',
    scopeClass: 'timebox-calendar',
    headerToolbar: false,
    height: '100%',
    allDaySlot: false,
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
    dayHeaderFormat: { weekday: 'short', day: 'numeric', month: 'short' },
    slotHeaderFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    editable: true,
    droppable: true,
    events: events.value,
    eventDrop: saveMovedEvent,
    eventResize: saveMovedEvent,
    eventReceive: planDroppedFocusItem,
    eventClick: openItem,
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
        <div class="row items-center q-gutter-x-sm q-pa-sm">
            <q-btn
                flat
                round
                dense
                icon="chevron_left"
                :aria-label="__('Previous days')"
                data-test="calendar-previous"
                @click="showPage(calendar.previousStart)"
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
                @click="showPage(calendar.nextStart)"
            />
            <div class="text-subtitle1 q-ml-md" data-test="calendar-title">
                {{ title }}
            </div>
        </div>

        <div class="col timebox-calendar__body">
            <!-- Re-created when paging, so it opens at the new start date. -->
            <FullCalendar
                :key="`${calendar.start}-${locale}`"
                :options="options"
            />
        </div>

        <TimeboxItemDialog v-model="isDialogOpen" :item="selectedItem" />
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
