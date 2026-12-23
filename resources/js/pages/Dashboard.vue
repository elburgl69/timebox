<script setup lang="ts">
import { Draggable } from '@fullcalendar/vue3/interaction';
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import TimeboxCalendar from '@/components/TimeboxCalendar.vue';
import { visitCalendarDate } from '@/lib/calendar';
import { __, dateLocale, translatable } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { CalendarConfig, TimeboxItem, TodoItemSummary } from '@/types';

const props = defineProps<{
    calendar: CalendarConfig;
    timeboxItems: TimeboxItem[];
    todoItems: TodoItemSummary[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Dashboard'),
                href: dashboard(),
            },
        ],
        drawerPanel: {
            title: translatable('Calendar'),
            icon: 'calendar_month',
        },
    },
});

/**
 * The to-do list lives in the drawer (teleported with `defer`), so make its items
 * draggable once the list element exists, and again if it is re-created.
 */
const todoList = ref<HTMLElement | null>(null);
let draggable: Draggable | null = null;

watch(
    todoList,
    (element) => {
        draggable?.destroy();
        draggable = element
            ? new Draggable(element, {
                  itemSelector: '.todo-draggable',
                  eventData: (item: HTMLElement) => ({
                      title: item.dataset.todoTitle ?? '',
                      duration: { minutes: props.calendar.newItemMinutes },
                      extendedProps: {
                          todoItemId: Number(item.dataset.todoId),
                      },
                  }),
              })
            : null;
    },
    { flush: 'post' },
);

onBeforeUnmount(() => draggable?.destroy());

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

function formatDueDate(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(dateLocale(), {
        day: 'numeric',
        month: 'short',
    });
}
</script>

<template>
    <!-- One root element, so Inertia's shared props can be passed on without a Vue warning. -->
    <div>
        <Head :title="__('Dashboard')" />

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

                <q-item-label header>{{ __('To-do items') }}</q-item-label>

                <div
                    v-if="todoItems.length"
                    class="text-caption text-muted q-px-md q-mb-xs"
                >
                    {{ __('Drag a to-do into the calendar.') }}
                </div>

                <div ref="todoList">
                    <q-list dense>
                        <q-item
                            v-for="todo in todoItems"
                            :key="todo.id"
                            class="todo-draggable"
                            :data-todo-id="todo.id"
                            :data-todo-title="todo.title"
                            data-test="todo-draggable"
                        >
                            <q-item-section
                                avatar
                                class="todo-draggable__handle"
                            >
                                <q-icon name="drag_indicator" size="xs" />
                            </q-item-section>
                            <q-item-section>
                                <q-item-label lines="2">{{
                                    todo.title
                                }}</q-item-label>
                                <q-item-label v-if="todo.dueAt" caption>
                                    {{
                                        __('Due :date', {
                                            date: formatDueDate(todo.dueAt),
                                        })
                                    }}
                                </q-item-label>
                            </q-item-section>
                            <q-item-section v-if="todo.plannedCount > 0" side>
                                <q-badge
                                    color="primary"
                                    :label="todo.plannedCount"
                                    :aria-label="
                                        plannedLabel(todo.plannedCount)
                                    "
                                >
                                    <q-tooltip>
                                        {{ plannedLabel(todo.plannedCount) }}
                                    </q-tooltip>
                                </q-badge>
                            </q-item-section>
                        </q-item>
                    </q-list>
                </div>

                <div
                    v-if="!todoItems.length"
                    class="text-caption text-muted q-px-md"
                >
                    {{ __('No open to-do items.') }}
                </div>
            </div>
        </Teleport>

        <q-card flat bordered class="dashboard-main" data-test="dashboard-main">
            <TimeboxCalendar
                :calendar="calendar"
                :timebox-items="timeboxItems"
            />
        </q-card>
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
.dashboard-main {
    height: calc(100vh - 51px - 32px);
    overflow: hidden;
}

.todo-draggable {
    cursor: grab;
}

.todo-draggable__handle {
    min-width: 28px;
}
</style>
