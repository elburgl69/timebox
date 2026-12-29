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
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import DateTimeInput from '@/components/DateTimeInput.vue';
import FocusItemLog from '@/components/FocusItemLog.vue';
import { useOffline } from '@/composables/useOffline';
import { formatTimeRange, minutesBetween } from '@/lib/calendar';
import { subtreeIds } from '@/lib/focusTree';
import { __ } from '@/lib/i18n';
import { store, update } from '@/routes/focus-items';
import { destroy } from '@/routes/timebox-items';
import type {
    Assignee,
    FocusItemDialogTarget,
    FocusItemSummary,
    FocusStatus,
    FocusStatusOption,
} from '@/types';

const props = defineProps<{
    /** What the dialog was opened for; see FocusItemDialogTarget. */
    target: FocusItemDialogTarget | null;
    /** The user's focus items as a tree, offered as parents. */
    focusItems: FocusItemSummary[];
    /**
     * The users the focus item can be assigned to: the user and the members of their groups and organisations.
     */
    assignees: Assignee[];
    /** The focus item statuses to choose from, with their names in the current language. */
    statuses: FocusStatusOption[];
}>();

const emit = defineEmits<{
    /** The dialog has closed, so a selection in the calendar can be cleared. */
    hide: [];
}>();

/** Whether the dialog is open (v-model). */
const isOpen = defineModel<boolean>({ required: true });

/** Offline, or showing a copy kept for offline use: the focus item can be read, but not saved. */
const { isReadOnly } = useOffline();

const page = usePage();

/** Props reloaded after a save or delete. */
const reloadedProps = ['timeboxItems', 'focusItems'];

/** The longest title a focus item can have (requirement 2.2). */
const TITLE_MAX_LENGTH = 80;

/** The focus item being edited: the one given, or the one the time box was planned for. */
const focusItem = computed(
    () =>
        props.target?.focusItem ?? props.target?.timeboxItem?.focusItem ?? null,
);
const timeboxItem = computed(() => props.target?.timeboxItem ?? null);
const selection = computed(() => props.target?.selection ?? null);
/** The focus item a new focus item becomes a sub item of. */
const parent = computed(() =>
    focusItem.value ? null : (props.target?.parent ?? null),
);

/** The day and times of the selected block or the time box, shown under the heading. */
const timeRange = computed(() => {
    const range = selection.value ?? timeboxItem.value;

    return range ? formatTimeRange(range.start, range.end) : '';
});

const form = useForm({
    title: '',
    description: '' as string | null,
    due_at: null as string | null,
    status: 'open' as FocusStatus,
    user_id: 0,
    parent_id: null as number | null,
});

/** Errors for the time box fields, which are sent with the form but aren't its fields. */
const timeboxError = computed(() => {
    const errors = form.errors as Record<string, string | undefined>;

    return errors.starts_at || errors.ends_at || errors.timebox_item_id || '';
});

/** The open tab: the focus item's fields, or its log. A new focus item has no log yet, so no tabs. */
const tab = ref<'details' | 'log'>('details');

/** The length of the time box the dialog was opened from, for the log's default text. */
const timeboxMinutes = computed(() =>
    timeboxItem.value
        ? minutesBetween(timeboxItem.value.start, timeboxItem.value.end)
        : null,
);

const isConfirmOpen = ref(false);
const isDeleting = ref(false);

// Start from the focus item, or the time box it was opened from, every time the dialog opens.
watch(
    () => [isOpen.value, props.target] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        const item = focusItem.value;

        form.defaults({
            title: (item?.title ?? timeboxItem.value?.title ?? '').slice(
                0,
                TITLE_MAX_LENGTH,
            ),
            description:
                item?.description ?? timeboxItem.value?.description ?? '',
            due_at: item?.dueAt ?? null,
            status: item?.status ?? 'open',
            user_id: item?.userId ?? page.props.auth.user.id,
            parent_id: item?.parentId ?? parent.value?.id ?? null,
        });
        form.reset();
        form.clearErrors();
        tab.value = item ? (props.target?.tab ?? 'details') : 'details';
    },
    { immediate: true },
);

/** A focus item's place in the tree, as "Website › Texts › Draft". */
function pathOf(id: number): string {
    const byId = new Map(props.focusItems.map((item) => [item.id, item]));
    const titles: string[] = [];

    for (
        let item = byId.get(id);
        item && titles.length <= byId.size;
        item = item.treeParentId ? byId.get(item.treeParentId) : undefined
    ) {
        titles.unshift(item.title);
    }

    return titles.join(' › ');
}

/**
 * The user's focus items with their place in the tree, except the focus item itself and its sub items, plus the
 * current parent if it isn't one of them.
 */
const parentOptions = computed(() => {
    const excluded = focusItem.value
        ? subtreeIds(props.focusItems, focusItem.value.id)
        : new Set<number>();
    const options = props.focusItems
        .filter((candidate) => !excluded.has(candidate.id))
        .map((candidate) => ({
            value: candidate.id,
            label: pathOf(candidate.id),
        }));
    const parentId = focusItem.value?.parentId;

    if (parentId && !options.some((option) => option.value === parentId)) {
        options.push({
            value: parentId,
            label: focusItem.value?.parentTitle ?? '',
        });
    }

    return options;
});

/** The users to assign to, plus the current assignee if they aren't one of them. */
const assigneeOptions = computed(() => {
    const options = props.assignees.map((assignee) => ({
        value: assignee.id,
        label: assignee.name,
    }));
    const userId = focusItem.value?.userId;

    if (userId && !options.some((option) => option.value === userId)) {
        options.push({ value: userId, label: __('Another user') });
    }

    return options;
});

const titleInput = ref<{ focus: () => void } | null>(null);

/**
 * Save the focus item. "Save and add another" keeps the dialog open for the next new focus item, with the same
 * parent and assignee, to split a focus item up or hand out several in a row. Not while read-only, also when Enter
 * submits the form.
 */
function save(addAnother = false): void {
    if (isReadOnly.value) {
        return;
    }

    const timeboxFields = focusItem.value
        ? {}
        : selection.value
          ? { starts_at: selection.value.start, ends_at: selection.value.end }
          : timeboxItem.value
            ? { timebox_item_id: timeboxItem.value.id }
            : {};

    form.transform((data) => ({
        ...data,
        description: data.description || null,
        due_at: data.due_at || null,
        ...timeboxFields,
    })).submit(focusItem.value ? update(focusItem.value.id) : store(), {
        only: reloadedProps,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            if (!addAnother) {
                isOpen.value = false;

                return;
            }

            form.defaults({
                ...form.data(),
                title: '',
                description: '',
                due_at: null,
                status: 'open',
            });
            form.reset();
            nextTick(() => titleInput.value?.focus());
        },
    });
}

/** Delete the time box the dialog was opened from, and close the dialog. Its focus item stays. */
function deleteTimeboxItem(): void {
    if (!timeboxItem.value) {
        return;
    }

    isDeleting.value = true;
    router.visit(destroy(timeboxItem.value.id), {
        only: reloadedProps,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isConfirmOpen.value = false;
            isOpen.value = false;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
}
</script>

<template>
    <!-- Full screen on a phone; a card of its own width on larger screens. -->
    <q-dialog
        v-model="isOpen"
        :maximized="$q.screen.xs"
        data-test="focus-item-dialog"
        @hide="emit('hide')"
    >
        <q-card
            :style="$q.screen.xs ? undefined : 'width: 560px; max-width: 92vw'"
        >
            <q-card-section>
                <div class="text-h6">
                    {{
                        focusItem ? __('Edit focus item') : __('New focus item')
                    }}
                </div>
                <div
                    v-if="parent"
                    class="text-body2 text-muted"
                    data-test="focus-item-parent-title"
                >
                    {{ __('Sub item of :title', { title: parent.title }) }}
                </div>
                <div
                    v-if="timeRange"
                    class="text-body2 text-muted"
                    data-test="focus-item-time-range"
                >
                    {{ timeRange }}
                </div>
            </q-card-section>

            <template v-if="focusItem">
                <q-tabs
                    v-model="tab"
                    dense
                    no-caps
                    align="left"
                    active-color="primary"
                    indicator-color="primary"
                    class="q-px-md"
                >
                    <q-tab
                        name="details"
                        :label="__('Focus item')"
                        data-test="focus-item-tab-details"
                    />
                    <q-tab
                        name="log"
                        :label="__('Log')"
                        data-test="focus-item-tab-log"
                    />
                </q-tabs>
                <q-separator />
            </template>

            <q-form v-show="tab === 'details'" @submit="save()">
                <q-card-section
                    class="q-gutter-y-sm"
                    :class="{ 'q-pt-none': !focusItem }"
                >
                    <q-input
                        ref="titleInput"
                        v-model="form.title"
                        outlined
                        autofocus
                        counter
                        :label="__('Title')"
                        :maxlength="TITLE_MAX_LENGTH"
                        data-test="focus-item-title"
                        :error="!!form.errors.title"
                        :error-message="form.errors.title"
                    />
                    <q-input
                        v-model="form.description"
                        outlined
                        autogrow
                        type="textarea"
                        :label="__('Description')"
                        input-style="min-height: 4.5em"
                        data-test="focus-item-description"
                        :error="!!form.errors.description"
                        :error-message="form.errors.description"
                    />

                    <div class="row q-col-gutter-md">
                        <div class="col-12 col-sm-6">
                            <q-select
                                v-model="form.status"
                                outlined
                                emit-value
                                map-options
                                :options="statuses"
                                :label="__('Status')"
                                data-test="focus-item-status"
                                :error="!!form.errors.status"
                                :error-message="form.errors.status"
                            />
                        </div>
                        <div class="col-12 col-sm-6">
                            <DateTimeInput
                                v-model="form.due_at"
                                clearable
                                :label="__('Due date')"
                                data-test="focus-item-due-at"
                                :error="!!form.errors.due_at"
                                :error-message="form.errors.due_at"
                            />
                        </div>
                        <div class="col-12 col-sm-6">
                            <q-select
                                v-model="form.user_id"
                                outlined
                                emit-value
                                map-options
                                :options="assigneeOptions"
                                :label="__('Assigned to')"
                                data-test="focus-item-user"
                                :error="!!form.errors.user_id"
                                :error-message="form.errors.user_id"
                            />
                        </div>
                        <div class="col-12 col-sm-6">
                            <q-select
                                v-model="form.parent_id"
                                outlined
                                clearable
                                emit-value
                                map-options
                                :options="parentOptions"
                                :label="__('Parent focus item')"
                                data-test="focus-item-parent"
                                :error="!!form.errors.parent_id"
                                :error-message="form.errors.parent_id"
                            />
                        </div>
                    </div>

                    <div v-if="timeboxError" class="text-caption text-negative">
                        {{ timeboxError }}
                    </div>
                    <div v-if="timeboxItem" class="text-caption text-muted">
                        {{
                            __(
                                'Drag the time box in the calendar to change its time.',
                            )
                        }}
                    </div>
                </q-card-section>

                <q-card-actions class="q-px-md q-pb-md">
                    <q-btn
                        v-if="timeboxItem"
                        flat
                        no-caps
                        color="negative"
                        icon="delete"
                        :disable="isReadOnly"
                        :label="__('Delete time box')"
                        data-test="timebox-item-delete"
                        @click="isConfirmOpen = true"
                    />
                    <q-space />
                    <q-btn v-close-popup flat no-caps :label="__('Cancel')" />
                    <q-btn
                        v-if="!focusItem && !selection && !timeboxItem"
                        outline
                        no-caps
                        color="primary"
                        :label="__('Save and add another')"
                        data-test="focus-item-save-another"
                        :disable="isReadOnly"
                        :loading="form.processing"
                        @click="save(true)"
                    />
                    <q-btn
                        type="submit"
                        unelevated
                        no-caps
                        color="primary"
                        :label="focusItem ? __('Save') : __('Create')"
                        data-test="focus-item-save"
                        :disable="isReadOnly"
                        :loading="form.processing"
                    />
                </q-card-actions>
            </q-form>

            <template v-if="focusItem && tab === 'log'">
                <q-card-section>
                    <FocusItemLog
                        :focus-item-id="focusItem.id"
                        :timebox-minutes="timeboxMinutes"
                    />
                </q-card-section>
                <q-card-actions align="right" class="q-px-md q-pb-md">
                    <q-btn v-close-popup flat no-caps :label="__('Close')" />
                </q-card-actions>
            </template>
        </q-card>

        <q-dialog v-model="isConfirmOpen">
            <q-card style="width: 420px; max-width: 90vw">
                <q-card-section>
                    <div class="text-h6">{{ __('Delete time box') }}</div>
                    <p class="text-body2 text-muted q-mt-sm q-mb-none">
                        {{
                            __(
                                'Are you sure you want to delete ":title"? The focus item it was planned for stays in your list.',
                                { title: timeboxItem?.title ?? '' },
                            )
                        }}
                    </p>
                </q-card-section>
                <q-card-actions align="right">
                    <q-btn v-close-popup flat no-caps :label="__('Cancel')" />
                    <q-btn
                        unelevated
                        no-caps
                        color="negative"
                        :label="__('Delete time box')"
                        data-test="timebox-item-confirm-delete"
                        :loading="isDeleting"
                        @click="deleteTimeboxItem"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </q-dialog>
</template>
