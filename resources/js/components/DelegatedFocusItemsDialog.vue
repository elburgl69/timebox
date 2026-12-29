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
import { router, useHttp } from '@inertiajs/vue3';
import { Notify } from 'quasar';
import { ref, watch } from 'vue';
import ConnectionNeeded from '@/components/ConnectionNeeded.vue';
import { useOffline } from '@/composables/useOffline';
import { formatMoment } from '@/lib/calendar';
import { __ } from '@/lib/i18n';
import { index } from '@/routes/delegated-focus-items';
import { accept, decline } from '@/routes/focus-items';
import type { DelegatedFocusItem } from '@/types';

/**
 * The focus items others delegated to the user, which they accept (into their focus item list) or decline
 * (back to the creator, with an optional reason for its log): requirements 2.3 and 2.4.
 */
const open = defineModel<boolean>({ required: true });

const focusItems = ref<DelegatedFocusItem[] | null>(null);
const loader = useHttp();
/** Whether the focus items couldn't be loaded for want of a connection. */
const loadFailed = ref(false);
/** Offline, or showing a copy kept for offline use: nothing can be answered. */
const { isOffline, isReadOnly } = useOffline();

/** The item whose reason field is shown, and the reason typed so far. */
const decliningId = ref<number | null>(null);
const reason = ref('');
/** The item whose answer is being saved. */
const savingId = ref<number | null>(null);

/** Tell the user that a request failed. */
function failed(): void {
    Notify.create({
        type: 'negative',
        message: __('Something went wrong.'),
    });
}

/**
 * Fetch the focus items waiting for an answer; the list shows skeletons until they arrive. Without a connection,
 * say so instead.
 */
function load(): void {
    focusItems.value = null;
    loadFailed.value = false;
    loader
        .submit(index(), {
            onSuccess: (response) => {
                focusItems.value = response as DelegatedFocusItem[];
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

// Back online: load what couldn't be loaded.
watch(isOffline, (offline) => {
    if (!offline && open.value && loadFailed.value) {
        load();
    }
});

watch(
    open,
    (isOpen) => {
        if (isOpen) {
            decliningId.value = null;
            reason.value = '';
            load();
        }
    },
    { immediate: true },
);

/** Leave out an answered item, and close the popup once nothing is left. */
function answered(id: number): void {
    focusItems.value = (focusItems.value ?? []).filter(
        (focusItem) => focusItem.id !== id,
    );
    decliningId.value = null;
    reason.value = '';

    if (focusItems.value.length === 0) {
        open.value = false;
    }
}

/**
 * Accepting or declining redirects back, which updates the header's badge and the calendar's focus items. Not while
 * read-only, also when Enter submits the reason.
 */
function answer(focusItem: DelegatedFocusItem, isAccepting: boolean): void {
    if (isReadOnly.value) {
        return;
    }

    savingId.value = focusItem.id;
    router.visit(isAccepting ? accept(focusItem.id) : decline(focusItem.id), {
        data: isAccepting ? {} : { reason: reason.value },
        only: ['auth', 'focusItems'],
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => answered(focusItem.id),
        onError: failed,
        onFinish: () => (savingId.value = null),
    });
}

/** Show the (empty) reason field for declining this focus item. */
function startDeclining(focusItem: DelegatedFocusItem): void {
    decliningId.value = focusItem.id;
    reason.value = '';
}
</script>

<template>
    <!-- Full screen on a phone; a card of its own width on larger screens. -->
    <q-dialog v-model="open" :maximized="$q.screen.xs">
        <q-card
            :style="$q.screen.xs ? undefined : 'width: 560px; max-width: 95vw'"
        >
            <q-card-section class="row items-center no-wrap">
                <div class="text-h6">{{ __('Delegated to you') }}</div>
                <q-space />
                <q-btn
                    v-close-popup
                    flat
                    round
                    dense
                    icon="close"
                    :aria-label="__('Close')"
                />
            </q-card-section>
            <q-card-section class="q-pt-none text-muted">
                {{
                    __(
                        'Accept a focus item to put it in your list, or decline it to give it back.',
                    )
                }}
            </q-card-section>

            <q-card-section v-if="loadFailed" class="q-pt-none">
                <ConnectionNeeded @retry="load" />
            </q-card-section>

            <q-card-section
                v-else-if="focusItems === null"
                class="q-gutter-md q-pt-none"
            >
                <div v-for="n in 2" :key="n">
                    <q-skeleton type="text" width="60%" />
                    <q-skeleton type="text" width="40%" />
                </div>
            </q-card-section>

            <q-list v-else separator data-test="delegated-focus-items">
                <q-item
                    v-for="focusItem in focusItems"
                    :key="focusItem.id"
                    class="q-py-md"
                >
                    <q-item-section>
                        <q-item-label class="text-weight-medium">{{
                            focusItem.title
                        }}</q-item-label>
                        <q-item-label caption>
                            <span class="q-mr-sm">
                                <q-icon name="person_outline" />
                                {{
                                    __('From :name', {
                                        name: focusItem.creatorName,
                                    })
                                }}
                            </span>
                            <span v-if="focusItem.dueAt" class="q-mr-sm">{{
                                __('Due :date', {
                                    date: formatMoment(focusItem.dueAt),
                                })
                            }}</span>
                            <span v-if="focusItem.parentTitle">{{
                                __('Part of :title', {
                                    title: focusItem.parentTitle,
                                })
                            }}</span>
                        </q-item-label>
                        <q-item-label
                            v-if="focusItem.description"
                            caption
                            lines="3"
                            class="q-mt-xs"
                            >{{ focusItem.description }}</q-item-label
                        >

                        <q-form
                            v-if="decliningId === focusItem.id"
                            class="q-mt-sm"
                            @submit="answer(focusItem, false)"
                        >
                            <q-input
                                v-model="reason"
                                outlined
                                dense
                                autogrow
                                autofocus
                                type="textarea"
                                :label="__('Reason (optional)')"
                                data-test="decline-reason"
                            />
                            <div class="row justify-end q-gutter-sm q-mt-xs">
                                <q-btn
                                    flat
                                    no-caps
                                    :label="__('Cancel')"
                                    @click="decliningId = null"
                                />
                                <q-btn
                                    unelevated
                                    no-caps
                                    type="submit"
                                    color="negative"
                                    :label="__('Decline')"
                                    :loading="savingId === focusItem.id"
                                    :disable="isReadOnly"
                                    data-test="decline-confirm"
                                />
                            </div>
                        </q-form>
                        <div v-else class="row q-gutter-sm q-mt-sm">
                            <q-btn
                                unelevated
                                no-caps
                                color="primary"
                                icon="check"
                                :label="__('Accept')"
                                :loading="savingId === focusItem.id"
                                :disable="isReadOnly || savingId !== null"
                                data-test="delegated-accept"
                                @click="answer(focusItem, true)"
                            />
                            <q-btn
                                flat
                                no-caps
                                color="negative"
                                icon="close"
                                :label="__('Decline')"
                                :disable="isReadOnly || savingId !== null"
                                data-test="delegated-decline"
                                @click="startDeclining(focusItem)"
                            />
                        </div>
                    </q-item-section>
                </q-item>
            </q-list>
        </q-card>
    </q-dialog>
</template>
