<script setup lang="ts">
import { Draggable } from '@fullcalendar/vue3/interaction';
import { Head } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, watch } from 'vue';
import TimeboxCalendar from '@/components/TimeboxCalendar.vue';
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
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
        drawerPanel: {
            title: 'To-do items',
            icon: 'checklist',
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

function formatDueDate(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
    });
}
</script>

<template>
    <Head title="Dashboard" />

    <Teleport defer to="#app-drawer-panel">
        <div class="q-pb-md">
            <div
                v-if="todoItems.length"
                class="text-caption text-muted q-px-md q-mb-xs"
            >
                Drag a to-do into the calendar.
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
                        <q-item-section avatar class="todo-draggable__handle">
                            <q-icon name="drag_indicator" size="xs" />
                        </q-item-section>
                        <q-item-section>
                            <q-item-label lines="2">{{
                                todo.title
                            }}</q-item-label>
                            <q-item-label v-if="todo.dueAt" caption>
                                Due {{ formatDueDate(todo.dueAt) }}
                            </q-item-label>
                        </q-item-section>
                        <q-item-section v-if="todo.plannedCount > 0" side>
                            <q-badge
                                color="primary"
                                :label="todo.plannedCount"
                                :aria-label="`Planned ${todo.plannedCount} times`"
                            >
                                <q-tooltip>
                                    Planned {{ todo.plannedCount }}
                                    {{
                                        todo.plannedCount === 1
                                            ? 'time'
                                            : 'times'
                                    }}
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
                No open to-do items.
            </div>
        </div>
    </Teleport>

    <q-card flat bordered class="dashboard-main" data-test="dashboard-main">
        <TimeboxCalendar :calendar="calendar" :timebox-items="timeboxItems" />
    </q-card>
</template>

<style scoped lang="scss">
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
