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
import { Head, router, usePoll } from '@inertiajs/vue3';
import { Notify, useQuasar } from 'quasar';
import { computed, onMounted, ref, watch } from 'vue';
import AppointmentDialog from '@/components/AppointmentDialog.vue';
import FocusItemDialog from '@/components/FocusItemDialog.vue';
import FocusItemTree from '@/components/FocusItemTree.vue';
import TimeboxCalendar from '@/components/TimeboxCalendar.vue';
import { useOffline } from '@/composables/useOffline';
import { useTimeboxAlarms } from '@/composables/useTimeboxAlarms';
import {
    daysFrom,
    daysThatFit,
    hasStarted,
    visitCalendarDate,
} from '@/lib/calendar';
import { __, translatable } from '@/lib/i18n';
import { calendar as calendarPage } from '@/routes';
import {
    decline as declineFocusItem,
    destroy as destroyFocusItem,
    status as updateFocusItemStatus,
} from '@/routes/focus-items';
import {
    start as startTimeboxWork,
    stop as stopTimeboxWork,
} from '@/routes/timebox-items';
import type {
    Appointment,
    AppointmentsStatus,
    Assignee,
    CalendarConfig,
    CalendarSelection,
    FocusItemDialogTarget,
    FocusItemSummary,
    FocusStatusOption,
    TimeboxItem,
} from '@/types';

const props = defineProps<{
    /** The days shown, and the user's timebox settings that shape them. */
    calendar: CalendarConfig;
    /** The user's time boxes on those days. */
    timeboxItems: TimeboxItem[];
    /**
     * The user's focus items as a tree, flattened depth first: the drawer's list and the dialog's parents.
     */
    focusItems: FocusItemSummary[];
    /**
     * The users a focus item can be assigned to: the user and the members of their groups and organisations.
     */
    assignees: Assignee[];
    /** The focus item statuses, with their names in the current language. */
    focusStatuses: FocusStatusOption[];
    /** Deferred: undefined until the Outlook appointments have been fetched. */
    appointments?: AppointmentsStatus;
    /** The time box whose log to open (the `log` parameter, from an alarm's notification), or null. */
    logTarget?: TimeboxItem | null;
}>();

const $q = useQuasar();
const { isOffline, isReadOnly } = useOffline();

/**
 * Fetch the Outlook appointments again every 5 minutes, to pick up changes made in Outlook. Not while offline:
 * the whole page is fetched again when the network is back (useOffline()).
 */
const { start: startPolling, stop: stopPolling } = usePoll(
    5 * 60 * 1000,
    { only: ['appointments'] },
    { autoStart: !isOffline.value },
);

watch(isOffline, (offline) => (offline ? stopPolling() : startPolling()));

/** The Outlook appointment shown in the appointment dialog. */
const selectedAppointment = ref<Appointment | null>(null);
const isAppointmentDialogOpen = ref(false);

/** Show a double-clicked Outlook appointment in the appointment dialog. */
function openAppointment(appointment: Appointment): void {
    selectedAppointment.value = appointment;
    isAppointmentDialogOpen.value = true;
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Calendar'),
                href: calendarPage(),
            },
        ],
        drawerPanel: {
            title: translatable('Calendar'),
            icon: 'calendar_month',
        },
        fillHeight: true,
    },
});

/**
 * The focus item dialog, opened by selecting a block in the calendar, or by double-clicking
 * a time box in the calendar or a focus item in the list.
 */
const calendarRef = ref<InstanceType<typeof TimeboxCalendar> | null>(null);
const dialogTarget = ref<FocusItemDialogTarget | null>(null);
const isDialogOpen = ref(false);

/** Open the focus item dialog for what it was opened from (see FocusItemDialogTarget). */
function openDialog(target: FocusItemDialogTarget): void {
    dialogTarget.value = target;
    isDialogOpen.value = true;
}

/** Open the dialog for a new focus item, with a time box for the block selected in the calendar. */
function createForSelection(selection: CalendarSelection): void {
    openDialog({ selection });
}

/**
 * A double-clicked time box opens its focus item; one that has started (running or over) opens on the Log tab,
 * because that is when there is progress to note.
 */
function openTimeboxItem(timeboxItem: TimeboxItem): void {
    openDialog({
        timeboxItem,
        tab:
            timeboxItem.focusItem && hasStarted(timeboxItem.start)
                ? 'log'
                : 'details',
    });
}

/**
 * Start work on a time box: it is written in the focus item's log, and an alarm goes when it is time to update the
 * log. Alarms are turned on for this device first, while the click still counts for the permission prompt.
 */
function startWork(timeboxItem: TimeboxItem): void {
    void enableAlarms();
    router.visit(startTimeboxWork(timeboxItem.id), {
        only: ['timeboxItems'],
        preserveScroll: true,
        preserveState: true,
        onError: (errors) =>
            Notify.create({
                type: 'negative',
                message: errors.timebox ?? __('Work could not be started.'),
            }),
    });
}

/** Stop work on a time box before its alarm: the log opens, as when the alarm goes. */
function stopWork(timeboxItem: TimeboxItem): void {
    router.visit(stopTimeboxWork(timeboxItem.id), {
        only: ['timeboxItems'],
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => openLogOf(timeboxItem.id, timeboxItem),
        onError: (errors) =>
            Notify.create({
                type: 'negative',
                message: errors.timebox ?? __('Work could not be stopped.'),
            }),
    });
}

/** Open the Log tab of a time box's focus item, with the time box as the calendar has it now. */
function openLogOf(timeboxItemId: number, fallback: TimeboxItem): void {
    openDialog({
        timeboxItem:
            props.timeboxItems.find((item) => item.id === timeboxItemId) ??
            fallback,
        tab: 'log',
    });
}

const { enableAlarms, logRequest, logOpened, visitLog } = useTimeboxAlarms();

/** An alarm went while the calendar is open: open the log, or show the time box's day first when it isn't loaded. */
watch(
    logRequest,
    (request) => {
        if (!request) {
            return;
        }

        const timeboxItem = props.timeboxItems.find(
            (item) => item.id === request.timeboxItemId,
        );

        logOpened();

        if (timeboxItem) {
            openLogOf(timeboxItem.id, timeboxItem);
        } else {
            visitLog(request);
        }
    },
    { immediate: true },
);

/**
 * Opened from an alarm's notification (`?log=`): open that time box's log, and take the parameter out of the address,
 * so a reload doesn't open it again.
 */
function openLogTarget(): void {
    if (!props.logTarget) {
        return;
    }

    openLogOf(props.logTarget.id, props.logTarget);

    const url = new URL(window.location.href);

    url.searchParams.delete('log');
    router.replace({
        url: url.pathname + url.search,
        props: (current) => ({ ...current, logTarget: null }),
        preserveScroll: true,
        preserveState: true,
    });
}

onMounted(openLogTarget);
watch(() => props.logTarget, openLogTarget);

/** Open a focus item from the list (double-clicked, or Edit in its menu) in the dialog. */
function openFocusItem(focusItem: FocusItemSummary): void {
    openDialog({ focusItem });
}

/** "Add sub item" in a focus item's menu: a new focus item under it. */
function addSubItem(focusItem: FocusItemSummary): void {
    openDialog({ parent: { id: focusItem.id, title: focusItem.title } });
}

/** The list's add button: a new focus item without a time box, which goes to the end of the list. */
function createFocusItem(): void {
    openDialog({});
}

/**
 * How many of the loaded days the calendar shows: as many as fit the screen (1 on a phone, 3 on a tablet), never more
 * than the user's setting. It follows the screen at once, when the window is resized or a phone turned.
 */
const visibleDayCount = computed(() =>
    Math.min(props.calendar.dayCount, daysThatFit($q.screen)),
);

/** The days the main calendar shows, as YYYY/MM/DD (QDate's event format). */
const visibleDays = computed(
    () =>
        new Set(
            daysFrom(props.calendar.start, visibleDayCount.value).map((day) =>
                day.replaceAll('-', '/'),
            ),
        ),
);

/** Mark the days the main calendar shows in the month calendar. */
function isVisibleDay(date: string): boolean {
    return visibleDays.value.has(date);
}

/** Picking a day in the month calendar starts the main calendar there. */
function pickDate(date: string | null): void {
    if (date && date !== props.calendar.start) {
        visitCalendarDate(date);
    }
}

/** The checkbox ticks a focus item as finished (closed), or unticks it, which opens it again. */
function setClosed(focusItem: FocusItemSummary, closed: boolean): void {
    router.visit(updateFocusItemStatus(focusItem.id), {
        data: { closed },
        only: ['focusItems'],
        preserveScroll: true,
        preserveState: true,
        onError: () =>
            Notify.create({
                type: 'negative',
                message: __('The focus item could not be changed.'),
            }),
    });
}

/** The trash can deletes a focus item, after the user confirms. */
function confirmDelete(focusItem: FocusItemSummary): void {
    $q.dialog({
        title: __('Delete focus item'),
        message: __(
            'Delete ":title"? Its sub items and the time boxes planned for it are deleted too.',
            { title: focusItem.title },
        ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Delete'),
        },
    }).onOk(() => {
        router.visit(destroyFocusItem(focusItem.id), {
            only: ['focusItems', 'timeboxItems'],
            preserveScroll: true,
            preserveState: true,
            onError: () =>
                Notify.create({
                    type: 'negative',
                    message: __('The focus item could not be deleted.'),
                }),
        });
    });
}

/**
 * Give back a focus item someone delegated to the user, with an optional reason for its log (requirement 2.4):
 * it returns to its creator, and the user's time boxes for it are deleted.
 */
function confirmGiveBack(focusItem: FocusItemSummary): void {
    $q.dialog({
        title: __('Give back focus item'),
        message: __(
            'Give ":title" back to the person who delegated it to you? The time boxes you planned for it are deleted.',
            { title: focusItem.title },
        ),
        prompt: {
            model: '',
            type: 'textarea',
            outlined: true,
            autogrow: true,
            label: __('Reason (optional)'),
        },
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Give back'),
        },
    }).onOk((reason: string) => {
        router.visit(declineFocusItem(focusItem.id), {
            data: { reason },
            only: ['auth', 'focusItems', 'timeboxItems'],
            preserveScroll: true,
            preserveState: true,
            onError: () =>
                Notify.create({
                    type: 'negative',
                    message: __('The focus item could not be given back.'),
                }),
        });
    });
}
</script>

<template>
    <!-- One root element, so Inertia's shared props can be passed on without a Vue warning. -->
    <div class="full-height">
        <Head :title="__('Calendar')" />

        <Teleport defer to="#app-drawer-panel">
            <div class="q-pb-md">
                <q-date
                    :model-value="calendar.start"
                    mask="YYYY-MM-DD"
                    minimal
                    flat
                    no-unset
                    :first-day-of-week="1"
                    :events="isVisibleDay"
                    event-color="primary"
                    class="drawer-date"
                    data-test="drawer-date"
                    @update:model-value="pickDate"
                />

                <q-separator class="q-my-sm" />

                <div class="row items-center no-wrap q-pr-sm">
                    <q-item-label header class="col">{{
                        __('Focus items')
                    }}</q-item-label>
                    <q-btn
                        flat
                        round
                        dense
                        size="sm"
                        color="primary"
                        icon="add"
                        :disable="isReadOnly"
                        :aria-label="__('New focus item')"
                        data-test="focus-item-new"
                        @click="createFocusItem"
                    >
                        <q-tooltip>{{ __('New focus item') }}</q-tooltip>
                    </q-btn>
                </div>

                <div
                    v-if="focusItems.length"
                    class="text-caption text-muted q-px-md q-mb-xs"
                >
                    {{
                        __(
                            'Drag a focus item into the calendar, between items to move it, or onto an item to make it a sub item. Double-click to edit, right-click for more.',
                        )
                    }}
                </div>

                <FocusItemTree
                    :focus-items="focusItems"
                    :new-item-minutes="calendar.newItemMinutes"
                    @open="openFocusItem"
                    @add-sub-item="addSubItem"
                    @set-closed="setClosed"
                    @delete="confirmDelete"
                    @give-back="confirmGiveBack"
                />

                <div
                    v-if="!focusItems.length"
                    class="text-caption text-muted q-px-md"
                >
                    {{ __('No focus items yet.') }}
                </div>
            </div>
        </Teleport>

        <q-card flat bordered class="calendar-main" data-test="calendar-main">
            <TimeboxCalendar
                ref="calendarRef"
                :calendar="calendar"
                :visible-day-count="visibleDayCount"
                :timebox-items="timeboxItems"
                :appointments="appointments"
                @select="createForSelection"
                @open-item="openTimeboxItem"
                @open-appointment="openAppointment"
                @start-work="startWork"
                @stop-work="stopWork"
            />
        </q-card>

        <AppointmentDialog
            v-model="isAppointmentDialogOpen"
            :appointment="selectedAppointment"
        />

        <FocusItemDialog
            v-model="isDialogOpen"
            :target="dialogTarget"
            :focus-items="focusItems"
            :assignees="assignees"
            :statuses="focusStatuses"
            @hide="calendarRef?.unselect()"
        />
    </div>
</template>

<style scoped lang="scss">
/*
 * Fit the month calendar to the drawer instead of QDate's fixed 290px: full width, less padding
 * (7 day buttons of 32px need 224px across), and a lower minimum height, still enough for 6 weeks.
 */
.drawer-date {
    width: 100%;
    min-width: 0;

    :deep(.q-date__view) {
        min-height: 264px;
        padding: 8px;
    }
}

/* Fill the page, which is as high as the window below the header (the layout's fillHeight). */
.calendar-main {
    height: 100%;
    overflow: hidden;
}
</style>
