<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { dateLocale } from '@/lib/i18n';
import { destroy, update } from '@/routes/timebox-items';
import type { TimeboxItem } from '@/types';

const props = defineProps<{
    /** The time box to edit; the dialog shows nothing without one. */
    item: TimeboxItem | null;
}>();

const isOpen = defineModel<boolean>({ required: true });

/** Props reloaded after an edit or delete. */
const reloadedProps = ['timeboxItems', 'focusItems'];

const form = useForm({
    title: '',
    description: '' as string | null,
});

const isConfirmOpen = ref(false);
const isDeleting = ref(false);

// Start from the clicked time box every time the dialog opens.
watch(
    () => [isOpen.value, props.item] as const,
    ([open, item]) => {
        if (open && item) {
            form.defaults({
                title: item.title,
                description: item.description ?? '',
            });
            form.reset();
            form.clearErrors();
        }
    },
    { immediate: true },
);

/** Times are wall-clock values stored as UTC, so format them in UTC. */
const when = computed(() => {
    if (!props.item) {
        return '';
    }

    const start = new Date(`${props.item.start}Z`);
    const end = new Date(`${props.item.end}Z`);
    const time: Intl.DateTimeFormatOptions = {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: 'UTC',
    };
    const day = start.toLocaleDateString(dateLocale(), {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        timeZone: 'UTC',
    });

    return `${day}, ${start.toLocaleTimeString(dateLocale(), time)} – ${end.toLocaleTimeString(dateLocale(), time)}`;
});

function save(): void {
    if (!props.item) {
        return;
    }

    form.transform((data) => ({
        ...data,
        description: data.description || null,
    })).submit(update(props.item.id), {
        only: reloadedProps,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isOpen.value = false;
        },
    });
}

function deleteItem(): void {
    if (!props.item) {
        return;
    }

    isDeleting.value = true;
    router.visit(destroy(props.item.id), {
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
    <q-dialog v-model="isOpen" data-test="timebox-item-dialog">
        <q-card v-if="item" style="width: 480px; max-width: 90vw">
            <q-form @submit="save">
                <q-card-section>
                    <div class="text-h6">{{ __('Time box') }}</div>
                    <div class="text-body2 text-muted">{{ when }}</div>
                </q-card-section>

                <q-card-section class="q-pt-none q-gutter-y-md">
                    <q-input
                        v-model="form.title"
                        outlined
                        autofocus
                        :label="__('Title')"
                        maxlength="255"
                        data-test="timebox-item-title"
                        :error="!!form.errors.title"
                        :error-message="form.errors.title"
                    />
                    <q-input
                        v-model="form.description"
                        outlined
                        autogrow
                        type="textarea"
                        :label="__('Description')"
                        data-test="timebox-item-description"
                        :error="!!form.errors.description"
                        :error-message="form.errors.description"
                    />
                    <div class="text-caption text-muted">
                        {{
                            __(
                                'Drag the time box in the calendar to change its time.',
                            )
                        }}
                    </div>
                </q-card-section>

                <q-card-actions class="q-px-md q-pb-md">
                    <q-btn
                        flat
                        no-caps
                        color="negative"
                        icon="delete"
                        :label="__('Delete')"
                        data-test="timebox-item-delete"
                        @click="isConfirmOpen = true"
                    />
                    <q-space />
                    <q-btn v-close-popup flat no-caps :label="__('Cancel')" />
                    <q-btn
                        type="submit"
                        unelevated
                        no-caps
                        color="primary"
                        :label="__('Save')"
                        data-test="timebox-item-save"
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
                                { title: item?.title ?? '' },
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
                        @click="deleteItem"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </q-dialog>
</template>
