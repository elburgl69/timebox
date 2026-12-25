<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import { formatTimeRange } from '@/lib/calendar';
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
    assignees: Assignee[];
    statuses: FocusStatusOption[];
}>();

const emit = defineEmits<{
    /** The dialog has closed, so a selection in the calendar can be cleared. */
    hide: [];
}>();

const isOpen = defineModel<boolean>({ required: true });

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
    is_group: false,
    user_id: 0,
    parent_id: null as number | null,
});

/** Errors for the time box fields, which are sent with the form but aren't its fields. */
const timeboxError = computed(() => {
    const errors = form.errors as Record<string, string | undefined>;

    return errors.starts_at || errors.ends_at || errors.timebox_item_id || '';
});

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
            is_group: item?.isGroup ?? false,
            user_id: item?.userId ?? page.props.auth.user.id,
            parent_id: item?.parentId ?? parent.value?.id ?? null,
        });
        form.reset();
        form.clearErrors();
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
 * parent and assignee, to split a focus item up or hand out several in a row.
 */
function save(addAnother = false): void {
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
                is_group: false,
            });
            form.reset();
            nextTick(() => titleInput.value?.focus());
        },
    });
}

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
    <q-dialog
        v-model="isOpen"
        data-test="focus-item-dialog"
        @hide="emit('hide')"
    >
        <q-card style="width: 560px; max-width: 92vw">
            <q-form @submit="save()">
                <q-card-section>
                    <div class="text-h6">
                        {{
                            focusItem
                                ? __('Edit focus item')
                                : __('New focus item')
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

                <q-card-section class="q-pt-none q-gutter-y-sm">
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
                            <q-input
                                v-model="form.due_at"
                                outlined
                                clearable
                                mask="####-##-## ##:##"
                                :label="__('Due date')"
                                :hint="__('YYYY-MM-DD HH:MM')"
                                data-test="focus-item-due-at"
                                :error="!!form.errors.due_at"
                                :error-message="form.errors.due_at"
                            >
                                <template #append>
                                    <q-icon
                                        name="event"
                                        class="cursor-pointer"
                                        :aria-label="__('Pick a date')"
                                    >
                                        <q-popup-proxy
                                            cover
                                            transition-show="scale"
                                            transition-hide="scale"
                                        >
                                            <q-date
                                                v-model="form.due_at"
                                                mask="YYYY-MM-DD HH:mm"
                                                :first-day-of-week="1"
                                            >
                                                <div
                                                    class="row items-center justify-end"
                                                >
                                                    <q-btn
                                                        v-close-popup
                                                        flat
                                                        no-caps
                                                        color="primary"
                                                        :label="__('Close')"
                                                    />
                                                </div>
                                            </q-date>
                                        </q-popup-proxy>
                                    </q-icon>
                                    <q-icon
                                        name="access_time"
                                        class="cursor-pointer q-ml-xs"
                                        :aria-label="__('Pick a time')"
                                    >
                                        <q-popup-proxy
                                            cover
                                            transition-show="scale"
                                            transition-hide="scale"
                                        >
                                            <q-time
                                                v-model="form.due_at"
                                                mask="YYYY-MM-DD HH:mm"
                                                format24h
                                            >
                                                <div
                                                    class="row items-center justify-end"
                                                >
                                                    <q-btn
                                                        v-close-popup
                                                        flat
                                                        no-caps
                                                        color="primary"
                                                        :label="__('Close')"
                                                    />
                                                </div>
                                            </q-time>
                                        </q-popup-proxy>
                                    </q-icon>
                                </template>
                            </q-input>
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

                    <q-toggle
                        v-model="form.is_group"
                        :label="__('Group focus item')"
                        data-test="focus-item-is-group"
                    />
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
                        :loading="form.processing"
                    />
                </q-card-actions>
            </q-form>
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
