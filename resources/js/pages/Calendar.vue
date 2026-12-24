<script setup lang="ts">
import { Draggable } from '@fullcalendar/vue3/interaction';
import { Head, router, usePoll } from '@inertiajs/vue3';
import { Notify, useQuasar } from 'quasar';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppointmentDialog from '@/components/AppointmentDialog.vue';
import FocusItemDialog from '@/components/FocusItemDialog.vue';
import TimeboxCalendar from '@/components/TimeboxCalendar.vue';
import { visitCalendarDate } from '@/lib/calendar';
import { __, dateLocale, translatable } from '@/lib/i18n';
import { calendar as calendarPage } from '@/routes';
import {
    destroy as destroyFocusItem,
    reorder,
    status as updateFocusItemStatus,
} from '@/routes/focus-items';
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
    calendar: CalendarConfig;
    timeboxItems: TimeboxItem[];
    focusItems: FocusItemSummary[];
    assignees: Assignee[];
    focusStatuses: FocusStatusOption[];
    /** Deferred: undefined until the Outlook appointments have been fetched. */
    appointments?: AppointmentsStatus;
}>();

/** Fetch the Outlook appointments again every 5 minutes, to pick up changes made in Outlook. */
usePoll(5 * 60 * 1000, { only: ['appointments'] });

/** The Outlook appointment shown in the appointment dialog. */
const selectedAppointment = ref<Appointment | null>(null);
const isAppointmentDialogOpen = ref(false);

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
    },
});

/**
 * The focus item list in its display order. Reordering shows at once, before the server has
 * saved it; the next props from the server replace it.
 */
const orderedFocusItems = ref<FocusItemSummary[]>([...props.focusItems]);

watch(
    () => props.focusItems,
    (focusItems) => {
        orderedFocusItems.value = [...focusItems];
    },
);

/** Where a focus item dragged within the list would land: an index from 0 to the list's length. */
const dropIndex = ref<number | null>(null);
let draggedFocusItemId: number | null = null;

/** The pointer position FullCalendar's drag events carry. */
type DragPointer = { pageX: number; pageY: number; subjectEl: EventTarget };

/** The insertion index at the pointer, or null when it is outside the list. */
function insertionIndexAt(pointer: DragPointer): number | null {
    const list = focusList.value;

    if (!list) {
        return null;
    }

    const x = pointer.pageX - window.scrollX;
    const y = pointer.pageY - window.scrollY;
    const bounds = list.getBoundingClientRect();

    if (
        x < bounds.left ||
        x > bounds.right ||
        y < bounds.top ||
        y > bounds.bottom
    ) {
        return null;
    }

    const items = [...list.querySelectorAll<HTMLElement>('.focus-draggable')];
    const index = items.findIndex((item) => {
        const rect = item.getBoundingClientRect();

        return y < rect.top + rect.height / 2;
    });

    return index === -1 ? items.length : index;
}

/** Whether dropping at the index would move the dragged focus item at all. */
function movesItem(index: number | null): index is number {
    const from = orderedFocusItems.value.findIndex(
        (item) => item.id === draggedFocusItemId,
    );

    return (
        index !== null && from !== -1 && index !== from && index !== from + 1
    );
}

/** Move the dragged focus item to the index, and save the list's new order. */
function dropInList(index: number): void {
    const items = [...orderedFocusItems.value];
    const from = items.findIndex((item) => item.id === draggedFocusItemId);
    const [moved] = items.splice(from, 1);
    items.splice(index > from ? index - 1 : index, 0, moved);
    orderedFocusItems.value = items;

    router.visit(reorder(), {
        data: { ids: items.map((item) => item.id) },
        only: ['focusItems'],
        preserveScroll: true,
        preserveState: true,
        onError: () => {
            orderedFocusItems.value = [...props.focusItems];
        },
    });
}

/**
 * The focus item list lives in the drawer (teleported with `defer`), so make its items
 * draggable once the list element exists, and again if it is re-created. One drag does both:
 * dropped on the calendar it plans a time box, dropped in the list it reorders the list.
 */
const focusList = ref<HTMLElement | null>(null);
let draggable: Draggable | null = null;

function listenForReordering(dragging: Draggable['dragging']): void {
    dragging.emitter.on('dragstart', (pointer: DragPointer) => {
        draggedFocusItemId = Number(
            (pointer.subjectEl as HTMLElement).dataset.focusId,
        );
    });
    dragging.emitter.on('dragmove', (pointer: DragPointer) => {
        const index = insertionIndexAt(pointer);
        dropIndex.value = movesItem(index) ? index : null;
    });
    dragging.emitter.on('pointerup', () => {
        if (dropIndex.value !== null) {
            // Dropped in its new place, so the dragged copy shouldn't fly back.
            dragging.setMirrorNeedsRevert(false);
            dropInList(dropIndex.value);
        }
    });
    dragging.emitter.on('dragend', () => {
        dropIndex.value = null;
        draggedFocusItemId = null;
    });
}

watch(
    focusList,
    (element) => {
        draggable?.destroy();
        draggable = element
            ? new Draggable(element, {
                  // Finished (closed) focus items can't be planned or dragged any more.
                  itemSelector:
                      '.focus-draggable:not(.focus-draggable--closed)',
                  eventData: (item: HTMLElement) => ({
                      title: item.dataset.focusTitle ?? '',
                      duration: { minutes: props.calendar.newItemMinutes },
                      extendedProps: {
                          focusItemId: Number(item.dataset.focusId),
                      },
                  }),
              })
            : null;

        if (draggable) {
            listenForReordering(draggable.dragging);
        }
    },
    { flush: 'post' },
);

onBeforeUnmount(() => draggable?.destroy());

/**
 * The focus item dialog, opened by selecting a block in the calendar, or by double-clicking
 * a time box in the calendar or a focus item in the list.
 */
const calendarRef = ref<InstanceType<typeof TimeboxCalendar> | null>(null);
const dialogTarget = ref<FocusItemDialogTarget | null>(null);
const isDialogOpen = ref(false);

function openDialog(target: FocusItemDialogTarget): void {
    dialogTarget.value = target;
    isDialogOpen.value = true;
}

function createForSelection(selection: CalendarSelection): void {
    openDialog({ selection });
}

function openTimeboxItem(timeboxItem: TimeboxItem): void {
    openDialog({ timeboxItem });
}

function openFocusItem(focusItem: FocusItemSummary): void {
    openDialog({ focusItem });
}

/** The list's add button: a new focus item without a time box, which goes to the end of the list. */
function createFocusItem(): void {
    openDialog({});
}

/** The days the main calendar shows, as YYYY/MM/DD (QDate's event format). */
const visibleDays = computed(
    () => new Set(props.calendar.days.map((day) => day.replaceAll('-', '/'))),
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

const $q = useQuasar();

function isClosed(focusItem: FocusItemSummary): boolean {
    return focusItem.status === 'closed';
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

/** The day of a due date ("YYYY-MM-DD HH:mm"). */
function formatDueDate(dueAt: string): string {
    return new Date(`${dueAt.slice(0, 10)}T00:00:00`).toLocaleDateString(
        dateLocale(),
        {
            day: 'numeric',
            month: 'short',
        },
    );
}
</script>

<template>
    <!-- One root element, so Inertia's shared props can be passed on without a Vue warning. -->
    <div>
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
                            'Drag a focus item into the calendar or to another place in the list, or double-click it to edit it.',
                        )
                    }}
                </div>

                <div ref="focusList">
                    <q-list dense>
                        <q-item
                            v-for="(focusItem, index) in orderedFocusItems"
                            :key="focusItem.id"
                            class="focus-draggable"
                            :class="{
                                'focus-draggable--closed': isClosed(focusItem),
                                'focus-draggable--drop-before':
                                    dropIndex === index,
                                'focus-draggable--drop-after':
                                    dropIndex === orderedFocusItems.length &&
                                    index === orderedFocusItems.length - 1,
                            }"
                            :data-focus-id="focusItem.id"
                            :data-focus-title="focusItem.title"
                            data-test="focus-draggable"
                            @dblclick="openFocusItem(focusItem)"
                        >
                            <q-item-section
                                avatar
                                class="focus-draggable__handle"
                            >
                                <q-icon name="drag_indicator" size="xs" />
                            </q-item-section>
                            <q-item-section>
                                <q-item-label
                                    lines="2"
                                    :class="{
                                        'text-strike text-muted':
                                            isClosed(focusItem),
                                    }"
                                    >{{ focusItem.title }}</q-item-label
                                >
                                <q-item-label v-if="focusItem.dueAt" caption>
                                    {{
                                        __('Due :date', {
                                            date: formatDueDate(
                                                focusItem.dueAt,
                                            ),
                                        })
                                    }}
                                </q-item-label>
                            </q-item-section>
                            <!-- .stop: a quick second click on these shouldn't open the focus item dialog. -->
                            <q-item-section side @dblclick.stop>
                                <div class="row no-wrap items-center">
                                    <q-checkbox
                                        dense
                                        size="sm"
                                        :model-value="isClosed(focusItem)"
                                        :aria-label="__('Finished')"
                                        data-test="focus-item-finished"
                                        @update:model-value="
                                            (closed: boolean) =>
                                                setClosed(focusItem, closed)
                                        "
                                    >
                                        <q-tooltip>{{
                                            __('Finished')
                                        }}</q-tooltip>
                                    </q-checkbox>
                                    <q-btn
                                        v-if="focusItem.canDelete"
                                        flat
                                        round
                                        dense
                                        size="sm"
                                        icon="delete_outline"
                                        class="text-muted q-ml-xs"
                                        :aria-label="__('Delete focus item')"
                                        data-test="focus-item-delete"
                                        @click="confirmDelete(focusItem)"
                                    >
                                        <q-tooltip>{{
                                            __('Delete focus item')
                                        }}</q-tooltip>
                                    </q-btn>
                                </div>
                            </q-item-section>
                        </q-item>
                    </q-list>
                </div>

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
                :timebox-items="timeboxItems"
                :appointments="appointments"
                @select="createForSelection"
                @open-item="openTimeboxItem"
                @open-appointment="openAppointment"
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

/* Fill the page: viewport minus the header (50px toolbar + 1px border) and q-page's 16px padding. */
.calendar-main {
    height: calc(100vh - 51px - 32px);
    overflow: hidden;
}

/* Where a focus item dragged within the list will land. */
.focus-draggable--drop-before {
    box-shadow: inset 0 2px 0 var(--q-primary);
}

.focus-draggable--drop-after {
    box-shadow: inset 0 -2px 0 var(--q-primary);
}

.focus-draggable {
    cursor: grab;
}

.focus-draggable__handle {
    min-width: 28px;
}
</style>
