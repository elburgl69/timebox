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
import { useHttp } from '@inertiajs/vue3';
import { date, Notify } from 'quasar';
import { computed, ref, watch } from 'vue';
import ConnectionNeeded from '@/components/ConnectionNeeded.vue';
import DateTimeInput from '@/components/DateTimeInput.vue';
import { useOffline } from '@/composables/useOffline';
import { formatDuration, formatMoment } from '@/lib/calendar';
import { __ } from '@/lib/i18n';
import { notifyNetworkError } from '@/lib/networkErrorToast';
import { index, store } from '@/routes/focus-log-entries';
import type { FocusLog, FocusLogEntry } from '@/types';

/**
 * The Log tab of the focus item dialog (requirements 2.5 and 3.2): a form for a new entry, for the user the focus
 * item is assigned to, above its entries, newest first. The user who delegated it sees only the entries.
 */
const props = defineProps<{
    /** The focus item whose log is shown; the entries load again when it changes. */
    focusItemId: number;
    /** The length of the time box the dialog was opened from, for the default text; null without one. */
    timeboxMinutes: number | null;
}>();

const log = ref<FocusLog | null>(null);
const loader = useHttp();
/** Whether the entries couldn't be loaded for want of a connection. */
const loadFailed = ref(false);
/** Offline, or showing a copy kept for offline use: the entries can be read, but none added. */
const { isOffline, isReadOnly } = useOffline();

const form = useHttp({
    logged_at: '' as string | null,
    log: '',
});

/** "Just spent 1 hour 30 minutes on: ", with the planned time when there is one. */
const defaultText = computed(() => {
    const minutes = props.timeboxMinutes ?? log.value?.plannedMinutes ?? null;

    return `${
        minutes
            ? __('Just spent :duration on:', {
                  duration: formatDuration(minutes),
              })
            : __('Just worked on:')
    } `;
});

/** An empty form for the next entry: now, and the default text. */
function resetForm(): void {
    form.defaults({
        logged_at: date.formatDate(new Date(), 'YYYY-MM-DD HH:mm'),
        log: defaultText.value,
    });
    form.reset();
    form.clearErrors();
}

/** Tell the user that a request failed. */
function failed(): void {
    Notify.create({
        type: 'negative',
        message: __('Something went wrong.'),
    });
}

/** Load the focus item's log; without a connection, say so instead. */
function load(): void {
    log.value = null;
    loadFailed.value = false;
    loader
        .submit(index(props.focusItemId), {
            onSuccess: (response) => {
                log.value = response as FocusLog;
                resetForm();
            },
            onHttpException: () => {
                failed();

                return false;
            },
            onNetworkError: () => {
                loadFailed.value = true;
            },
        })
        .catch(() => {});
}

watch(() => props.focusItemId, load, { immediate: true });

// Back online: load what couldn't be loaded.
watch(isOffline, (offline) => {
    if (!offline && loadFailed.value) {
        load();
    }
});

/**
 * Save the form as a new log entry, show it at the top of the list and empty the form for the next one. The
 * dialog stays open.
 */
function addEntry(): void {
    if (isReadOnly.value) {
        return;
    }

    form.submit(store(props.focusItemId), {
        onSuccess: (response) => {
            log.value?.entries.unshift(response as FocusLogEntry);
            resetForm();
        },
        onHttpException: () => {
            failed();

            return false;
        },
        onNetworkError: notifyNetworkError,
    }).catch(() => {});
}
</script>

<template>
    <div class="q-gutter-y-md" data-test="focus-item-log">
        <ConnectionNeeded v-if="loadFailed" @retry="load" />

        <div v-else-if="!log" class="q-gutter-y-sm">
            <q-skeleton type="QInput" />
            <q-skeleton type="text" />
            <q-skeleton type="text" />
        </div>

        <template v-else>
            <q-form
                v-if="log.canLog"
                class="q-gutter-y-sm"
                data-test="focus-log-form"
                @submit="addEntry"
            >
                <DateTimeInput
                    v-model="form.logged_at"
                    :label="__('Moment')"
                    data-test="focus-log-logged-at"
                    :error="!!form.errors.logged_at"
                    :error-message="form.errors.logged_at"
                />
                <q-input
                    v-model="form.log"
                    outlined
                    autogrow
                    autofocus
                    type="textarea"
                    :label="__('Log entry')"
                    input-style="min-height: 4.5em"
                    data-test="focus-log-text"
                    :error="!!form.errors.log"
                    :error-message="form.errors.log"
                />
                <div class="row justify-end">
                    <q-btn
                        type="submit"
                        unelevated
                        no-caps
                        color="primary"
                        icon="add"
                        :label="__('Add to log')"
                        data-test="focus-log-add"
                        :disable="isReadOnly"
                        :loading="form.processing"
                    />
                </div>
            </q-form>
            <div v-else class="text-body2 text-muted">
                {{
                    __(
                        'Only the person this focus item is assigned to adds to its log.',
                    )
                }}
            </div>

            <q-list
                v-if="log.entries.length"
                bordered
                separator
                class="rounded-borders focus-log__history"
                data-test="focus-log-entries"
            >
                <q-item v-for="entry in log.entries" :key="entry.id">
                    <q-item-section>
                        <q-item-label caption>
                            {{ formatMoment(entry.loggedAt) }} ·
                            {{ entry.userName }}
                        </q-item-label>
                        <q-item-label class="focus-log__text">
                            {{ entry.log }}
                        </q-item-label>
                    </q-item-section>
                </q-item>
            </q-list>
            <div
                v-else
                class="text-body2 text-muted"
                data-test="focus-log-empty"
            >
                {{ __('No log entries yet.') }}
            </div>
        </template>
    </div>
</template>

<style scoped lang="scss">
.focus-log__history {
    max-height: 260px;
    overflow-y: auto;
}

.focus-log__text {
    white-space: pre-line;
}
</style>
