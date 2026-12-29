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
import { Draggable } from '@fullcalendar/vue3/interaction';
import { router } from '@inertiajs/vue3';
import { Notify, useQuasar } from 'quasar';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useAppDrawer } from '@/composables/useAppDrawer';
import { useOffline } from '@/composables/useOffline';
import {
    dropAtEnd,
    dropTarget,
    moveInTree,
    visibleRows,
} from '@/lib/focusTree';
import type { DropTarget } from '@/lib/focusTree';
import { __, dateLocale } from '@/lib/i18n';
import { move } from '@/routes/focus-items';
import type { FocusItemSummary } from '@/types';

const props = defineProps<{
    /** The user's focus items as a tree, flattened depth first. */
    focusItems: FocusItemSummary[];
    /** The length of a time box planned by dropping a focus item on the calendar. */
    newItemMinutes: number;
}>();

const emit = defineEmits<{
    /** A focus item was double-clicked, or Edit was chosen in its menu. */
    open: [focusItem: FocusItemSummary];
    /** Add sub item was chosen in a focus item's menu. */
    addSubItem: [focusItem: FocusItemSummary];
    /** A focus item's checkbox was ticked (`closed` true) or unticked (false). */
    setClosed: [focusItem: FocusItemSummary, closed: boolean];
    /** Its creator chose to delete a focus item, from its trash can or its menu. */
    delete: [focusItem: FocusItemSummary];
    /** Give back was chosen in the menu of a focus item someone else delegated to the user. */
    giveBack: [focusItem: FocusItemSummary];
}>();

/**
 * The tree as it shows. A move shows at once, before the server has saved it; the next props from the server
 * replace it.
 */
const rows = ref<FocusItemSummary[]>([...props.focusItems]);

watch(
    () => props.focusItems,
    (focusItems) => {
        rows.value = [...focusItems];
    },
);

/** The focus items whose sub items are hidden, remembered in this browser. */
const COLLAPSED_KEY = 'timebox.focusItems.collapsed';

/**
 * The ids of the focus items collapsed in this browser; none when nothing is stored or what is stored can't be
 * read.
 */
function readCollapsed(): Set<number> {
    try {
        const ids: unknown = JSON.parse(
            localStorage.getItem(COLLAPSED_KEY) ?? '[]',
        );

        return new Set(Array.isArray(ids) ? ids.map(Number) : []);
    } catch {
        return new Set();
    }
}

const collapsed = ref(readCollapsed());

/** Whether the sub items of the focus item with this id are shown. */
function isExpanded(id: number): boolean {
    return !collapsed.value.has(id);
}

/** Show or hide the sub items of the focus item with this id, and remember that in this browser. */
function setExpanded(id: number, expanded: boolean): void {
    const ids = new Set(collapsed.value);

    if (expanded) {
        ids.delete(id);
    } else {
        ids.add(id);
    }

    collapsed.value = ids;
    localStorage.setItem(COLLAPSED_KEY, JSON.stringify([...ids]));
}

const shownRows = computed(() => visibleRows(rows.value, isExpanded));

/** Whether the focus item is closed: shown struck through, and no longer draggable. */
function isClosed(focusItem: FocusItemSummary): boolean {
    return focusItem.status === 'closed';
}

/** Save a move: the tree shows it at once, and goes back if the server refuses it. */
function moveTo(focusItem: FocusItemSummary, target: DropTarget): void {
    rows.value = moveInTree(rows.value, focusItem.id, target);

    if (target.kind === 'child') {
        setExpanded(target.rowId, true);
    }

    router.visit(move(focusItem.id), {
        data: { parent_id: target.parentId, after_id: target.afterId },
        only: ['focusItems'],
        preserveScroll: true,
        preserveState: true,
        onError: () => {
            rows.value = [...props.focusItems];
            Notify.create({
                type: 'negative',
                message: __('The focus item could not be moved.'),
            });
        },
    });
}

/** "Move up a level": behind its current parent, at that parent's level. */
function moveUp(focusItem: FocusItemSummary): void {
    const parent = rows.value.find((row) => row.id === focusItem.treeParentId);

    if (parent) {
        moveTo(focusItem, {
            kind: 'after',
            rowId: parent.id,
            parentId: parent.treeParentId,
            afterId: parent.id,
            depth: parent.depth,
        });
    }
}

/** Where the focus item being dragged within the list would land. */
const drop = ref<DropTarget | null>(null);
let draggedId: number | null = null;

const draggedTitle = computed(
    () => rows.value.find((row) => row.id === draggedId)?.title ?? '',
);

/** The pointer position FullCalendar's drag events carry. */
type DragPointer = { pageX: number; pageY: number; subjectEl: EventTarget };

const list = ref<HTMLElement | null>(null);

/** The drop target under the pointer, or null outside the list or where a drop wouldn't move anything. */
function dropTargetAt(pointer: DragPointer): DropTarget | null {
    if (!list.value || draggedId === null) {
        return null;
    }

    const x = pointer.pageX - window.scrollX;
    const y = pointer.pageY - window.scrollY;
    const bounds = list.value.getBoundingClientRect();

    if (
        x < bounds.left ||
        x > bounds.right ||
        y < bounds.top ||
        y > bounds.bottom
    ) {
        return null;
    }

    for (const element of list.value.querySelectorAll<HTMLElement>(
        '[data-focus-id]',
    )) {
        const rect = element.getBoundingClientRect();

        if (y >= rect.top && y < rect.bottom) {
            return dropTarget(
                rows.value,
                Number(element.dataset.focusId),
                (y - rect.top) / rect.height,
                draggedId,
                isExpanded,
            );
        }
    }

    return dropAtEnd(rows.value, draggedId);
}

/**
 * The list lives in the drawer (teleported with `defer`), so make its items draggable once the list element
 * exists, and again if it is re-created. One drag does both: dropped on the calendar it plans a time box (the
 * calendar only takes the user's own focus items), dropped in the list it moves the item in the tree. Offline, or
 * showing a copy kept for offline use, nothing can be dragged or changed.
 */
let draggable: Draggable | null = null;
const { isReadOnly } = useOffline();
const $q = useQuasar();
const { stepAside } = useAppDrawer();

/**
 * On a narrow screen the drawer slides over the calendar: once a dragged focus item leaves it, the drawer closes, so
 * the item can be dropped anywhere in the calendar. Within the drawer the drag still moves it in the list.
 * FullCalendar keeps following the drag, also a touch drag, whose element only moves off the screen.
 */
function stepAsideWhenLeavingTheDrawer(pointer: DragPointer): void {
    const drawer = list.value?.closest('.q-drawer');

    if (
        $q.screen.lt.md &&
        drawer &&
        pointer.pageX - window.scrollX > drawer.getBoundingClientRect().right
    ) {
        stepAside();
    }
}

/**
 * Follow a drag of the list's items: mark where the dragged focus item would land, and move it there when it is
 * dropped in the list. A drop on the calendar leaves the tree alone; the calendar plans the time box itself.
 */
function listenForMoves(dragging: Draggable['dragging']): void {
    dragging.emitter.on('dragstart', (pointer: DragPointer) => {
        draggedId = Number((pointer.subjectEl as HTMLElement).dataset.focusId);
    });
    dragging.emitter.on('dragmove', (pointer: DragPointer) => {
        drop.value = dropTargetAt(pointer);
        stepAsideWhenLeavingTheDrawer(pointer);
    });
    dragging.emitter.on('pointerup', () => {
        const dragged = rows.value.find((row) => row.id === draggedId);

        if (drop.value && dragged) {
            // Dropped in its new place, so the dragged copy shouldn't fly back.
            dragging.setMirrorNeedsRevert(false);
            moveTo(dragged, drop.value);
        }
    });
    dragging.emitter.on('dragend', () => {
        drop.value = null;
        draggedId = null;
    });
}

watch(
    [list, isReadOnly],
    ([element, readOnly]) => {
        draggable?.destroy();
        draggable =
            element && !readOnly
                ? new Draggable(element, {
                      // Finished (closed) focus items can't be planned or moved any more.
                      itemSelector:
                          '.focus-draggable:not(.focus-draggable--closed)',
                      eventData: (item: HTMLElement) => ({
                          title: item.dataset.focusTitle ?? '',
                          duration: { minutes: props.newItemMinutes },
                          extendedProps: {
                              focusItemId: Number(item.dataset.focusId),
                          },
                      }),
                  })
                : null;

        if (draggable) {
            listenForMoves(draggable.dragging);
        }
    },
    { flush: 'post' },
);

onBeforeUnmount(() => draggable?.destroy());

/** The row whose menu is open (right click, long press or its ⋮ button). */
const menuFor = ref<number | null>(null);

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

/** The drop line's and highlight's classes for a row. */
function dropClasses(focusItem: FocusItemSummary): Record<string, boolean> {
    const target = drop.value;
    const here = target?.rowId === focusItem.id;

    return {
        'focus-draggable--drop-before': here && target?.kind === 'before',
        'focus-draggable--drop-after': here && target?.kind === 'after',
        'focus-draggable--drop-child': here && target?.kind === 'child',
    };
}
</script>

<template>
    <div ref="list" data-test="focus-item-tree">
        <q-list dense>
            <q-item
                v-for="focusItem in shownRows"
                :key="focusItem.id"
                class="focus-draggable"
                :class="{
                    'focus-draggable--closed': isClosed(focusItem),
                    'focus-draggable--mine': focusItem.isAssignedToMe,
                    ...dropClasses(focusItem),
                }"
                :style="{
                    paddingLeft: `${4 + focusItem.depth * 16}px`,
                    '--drop-indent': `${4 + (drop?.depth ?? 0) * 16}px`,
                }"
                :data-focus-id="focusItem.id"
                :data-focus-title="focusItem.title"
                data-test="focus-draggable"
                @dblclick="emit('open', focusItem)"
            >
                <q-item-section avatar class="focus-draggable__handle">
                    <div class="row no-wrap items-center">
                        <q-btn
                            v-if="focusItem.hasChildren"
                            flat
                            round
                            dense
                            size="xs"
                            :icon="
                                isExpanded(focusItem.id)
                                    ? 'expand_more'
                                    : 'chevron_right'
                            "
                            :aria-label="
                                isExpanded(focusItem.id)
                                    ? __('Hide sub items')
                                    : __('Show sub items')
                            "
                            :aria-expanded="isExpanded(focusItem.id)"
                            data-test="focus-item-expand"
                            @click="
                                setExpanded(
                                    focusItem.id,
                                    !isExpanded(focusItem.id),
                                )
                            "
                            @dblclick.stop
                        />
                        <span v-else class="focus-draggable__spacer" />
                        <q-icon
                            name="drag_indicator"
                            size="xs"
                            class="text-muted"
                        />
                    </div>
                </q-item-section>
                <q-item-section>
                    <q-item-label
                        lines="2"
                        :class="{
                            'text-strike text-muted': isClosed(focusItem),
                        }"
                        >{{ focusItem.title }}</q-item-label
                    >
                    <q-item-label
                        v-if="
                            focusItem.dueAt ||
                            !focusItem.isAssignedToMe ||
                            focusItem.declinedByName
                        "
                        caption
                    >
                        <span v-if="!focusItem.isAssignedToMe" class="q-mr-sm">
                            <q-icon name="person_outline" />
                            {{ focusItem.assigneeName }}
                        </span>
                        <span
                            v-if="focusItem.isAwaitingAcceptance"
                            class="q-mr-sm"
                            data-test="focus-item-awaiting-acceptance"
                        >
                            <q-icon name="hourglass_empty" />
                            {{ __('Awaiting acceptance') }}
                        </span>
                        <span
                            v-if="focusItem.declinedByName"
                            class="q-mr-sm text-negative"
                            data-test="focus-item-declined"
                        >
                            <q-icon name="undo" />
                            {{
                                __('Declined by :name', {
                                    name: focusItem.declinedByName,
                                })
                            }}
                        </span>
                        <span v-if="focusItem.dueAt">{{
                            __('Due :date', {
                                date: formatDueDate(focusItem.dueAt),
                            })
                        }}</span>
                    </q-item-label>
                </q-item-section>
                <!-- .stop: a quick second click on these shouldn't open the focus item dialog. -->
                <q-item-section side @dblclick.stop>
                    <div class="row no-wrap items-center">
                        <q-checkbox
                            dense
                            size="sm"
                            :disable="isReadOnly"
                            :model-value="isClosed(focusItem)"
                            :aria-label="__('Finished')"
                            data-test="focus-item-finished"
                            @update:model-value="
                                (closed: boolean) =>
                                    emit('setClosed', focusItem, closed)
                            "
                        >
                            <q-tooltip>{{ __('Finished') }}</q-tooltip>
                        </q-checkbox>
                        <q-btn
                            v-if="focusItem.canDelete"
                            flat
                            round
                            dense
                            size="sm"
                            icon="delete_outline"
                            class="text-muted q-ml-xs"
                            :disable="isReadOnly"
                            :aria-label="__('Delete focus item')"
                            data-test="focus-item-delete"
                            @click="emit('delete', focusItem)"
                        >
                            <q-tooltip>{{ __('Delete focus item') }}</q-tooltip>
                        </q-btn>
                        <q-btn
                            flat
                            round
                            dense
                            size="sm"
                            icon="more_vert"
                            class="text-muted"
                            :aria-label="__('More actions')"
                            data-test="focus-item-menu"
                            @click="menuFor = focusItem.id"
                        />
                    </div>
                </q-item-section>

                <div
                    v-if="drop?.kind === 'child' && drop.rowId === focusItem.id"
                    class="focus-draggable__drop-label text-caption"
                >
                    {{
                        __('↳ :title becomes a sub item', {
                            title: draggedTitle,
                        })
                    }}
                </div>

                <!-- Opens with a right click or long press on the row, or with its ⋮ button. -->
                <q-menu
                    context-menu
                    touch-position
                    :model-value="menuFor === focusItem.id"
                    @update:model-value="
                        (open: boolean) =>
                            (menuFor = open
                                ? focusItem.id
                                : menuFor === focusItem.id
                                  ? null
                                  : menuFor)
                    "
                >
                    <q-list dense style="min-width: 200px">
                        <q-item
                            v-close-popup
                            clickable
                            :disable="isReadOnly"
                            data-test="focus-item-add-sub-item"
                            @click="emit('addSubItem', focusItem)"
                        >
                            <q-item-section avatar>
                                <q-icon name="subdirectory_arrow_right" />
                            </q-item-section>
                            <q-item-section>{{
                                __('Add sub item')
                            }}</q-item-section>
                        </q-item>
                        <q-item
                            v-close-popup
                            clickable
                            data-test="focus-item-edit"
                            @click="emit('open', focusItem)"
                        >
                            <q-item-section avatar>
                                <q-icon name="edit" />
                            </q-item-section>
                            <q-item-section>{{ __('Edit') }}</q-item-section>
                        </q-item>
                        <q-item
                            v-close-popup
                            clickable
                            :disable="
                                isReadOnly || focusItem.treeParentId === null
                            "
                            data-test="focus-item-move-up"
                            @click="moveUp(focusItem)"
                        >
                            <q-item-section avatar>
                                <q-icon name="format_indent_decrease" />
                            </q-item-section>
                            <q-item-section>{{
                                __('Move up a level')
                            }}</q-item-section>
                        </q-item>
                        <q-item
                            v-if="focusItem.canGiveBack"
                            v-close-popup
                            clickable
                            :disable="isReadOnly"
                            data-test="focus-item-give-back"
                            @click="emit('giveBack', focusItem)"
                        >
                            <q-item-section avatar>
                                <q-icon name="undo" />
                            </q-item-section>
                            <q-item-section>{{
                                __('Give back')
                            }}</q-item-section>
                        </q-item>
                        <template v-if="focusItem.canDelete">
                            <q-separator />
                            <q-item
                                v-close-popup
                                clickable
                                :disable="isReadOnly"
                                class="text-negative"
                                data-test="focus-item-menu-delete"
                                @click="emit('delete', focusItem)"
                            >
                                <q-item-section avatar>
                                    <q-icon name="delete_outline" />
                                </q-item-section>
                                <q-item-section>{{
                                    __('Delete')
                                }}</q-item-section>
                            </q-item>
                        </template>
                    </q-list>
                </q-menu>
            </q-item>
        </q-list>
    </div>
</template>

<style scoped lang="scss">
.focus-draggable {
    position: relative;
    cursor: grab;
}

.focus-draggable__handle {
    min-width: 0;
    padding-right: 4px;
}

/* As wide as the expand button, so titles line up whether an item has sub items or not. */
.focus-draggable__spacer {
    display: inline-block;
    width: 20px;
}

/* Where a focus item dragged within the list will land: a line at the level it lands on... */
.focus-draggable--drop-before::before,
.focus-draggable--drop-after::after {
    content: '';
    position: absolute;
    left: var(--drop-indent);
    right: 0;
    height: 2px;
    background: var(--q-primary);
    pointer-events: none;
}

.focus-draggable--drop-before::before {
    top: 0;
}

.focus-draggable--drop-after::after {
    bottom: 0;
}

/* ...or, as a sub item, the item it goes under. */
.focus-draggable--drop-child {
    outline: 2px solid var(--q-primary);
    outline-offset: -2px;
    background: color-mix(in srgb, var(--q-primary) 10%, transparent);
}

.focus-draggable__drop-label {
    position: absolute;
    right: 8px;
    bottom: 2px;
    padding: 0 6px;
    border-radius: 4px;
    color: white;
    background: var(--q-primary);
    pointer-events: none;
}
</style>
