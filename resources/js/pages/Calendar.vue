<script setup lang="ts">
import { Draggable } from '@fullcalendar/vue3/interaction';
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import FocusItemDialog from '@/components/FocusItemDialog.vue';
import TimeboxCalendar from '@/components/TimeboxCalendar.vue';
import { visitCalendarDate } from '@/lib/calendar';
import { __, dateLocale, translatable } from '@/lib/i18n';
import { calendar as calendarPage } from '@/routes';
import type {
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
}>();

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
 * The focus item list lives in the drawer (teleported with `defer`), so make its items
 * draggable once the list element exists, and again if it is re-created.
 */
const focusList = ref<HTMLElement | null>(null);
let draggable: Draggable | null = null;

watch(
    focusList,
    (element) => {
        draggable?.destroy();
        draggable = element
            ? new Draggable(element, {
                  itemSelector: '.focus-draggable',
                  eventData: (item: HTMLElement) => ({
                      title: item.dataset.focusTitle ?? '',
                      duration: { minutes: props.calendar.newItemMinutes },
                      extendedProps: {
                          focusItemId: Number(item.dataset.focusId),
                      },
                  }),
              })
            : null;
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

function plannedLabel(count: number): string {
    return count === 1
        ? __('Planned once')
        : __('Planned :count times', { count });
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

                <q-item-label header>{{ __('Focus items') }}</q-item-label>

                <div
                    v-if="focusItems.length"
                    class="text-caption text-muted q-px-md q-mb-xs"
                >
                    {{
                        __(
                            'Drag a focus item into the calendar, or double-click it to edit it.',
                        )
                    }}
                </div>

                <div ref="focusList">
                    <q-list dense>
                        <q-item
                            v-for="focusItem in focusItems"
                            :key="focusItem.id"
                            class="focus-draggable"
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
                                <q-item-label lines="2">{{
                                    focusItem.title
                                }}</q-item-label>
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
                            <q-item-section
                                v-if="focusItem.plannedCount > 0"
                                side
                            >
                                <q-badge
                                    color="primary"
                                    :label="focusItem.plannedCount"
                                    :aria-label="
                                        plannedLabel(focusItem.plannedCount)
                                    "
                                >
                                    <q-tooltip>
                                        {{
                                            plannedLabel(focusItem.plannedCount)
                                        }}
                                    </q-tooltip>
                                </q-badge>
                            </q-item-section>
                        </q-item>
                    </q-list>
                </div>

                <div
                    v-if="!focusItems.length"
                    class="text-caption text-muted q-px-md"
                >
                    {{ __('No open focus items.') }}
                </div>
            </div>
        </Teleport>

        <q-card flat bordered class="calendar-main" data-test="calendar-main">
            <TimeboxCalendar
                ref="calendarRef"
                :calendar="calendar"
                :timebox-items="timeboxItems"
                @select="createForSelection"
                @open-item="openTimeboxItem"
            />
        </q-card>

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

.focus-draggable {
    cursor: grab;
}

.focus-draggable__handle {
    min-width: 28px;
}
</style>
