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
/**
 * The header's sign that nothing can be changed now: offline, or the page shows a copy the service worker kept
 * because the server can't be reached. It says how old the data is, in a tooltip, and in a toast when it appears or
 * is clicked, because touch screens have no tooltips.
 */
import { usePage } from '@inertiajs/vue3';
import { Notify } from 'quasar';
import { computed, watch } from 'vue';
import { useOffline } from '@/composables/useOffline';
import { __, dateLocale } from '@/lib/i18n';

const page = usePage();
const { isOffline, isReadOnly } = useOffline();

/** When the server fetched the data shown, like "Tue 29 Dec, 10:15". */
const fetchedAt = computed(() =>
    new Date(page.props.generatedAt).toLocaleString(dateLocale(), {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }),
);

const explanation = computed(() =>
    isOffline.value
        ? __(
              "You're offline. You're seeing your data as of :time, and changes can't be saved.",
              { time: fetchedAt.value },
          )
        : __(
              "The server can't be reached right now. You're seeing your data as of :time, and changes can't be saved.",
              { time: fetchedAt.value },
          ),
);

/** Show the explanation as a toast. */
function explain(): void {
    Notify.create({
        type: 'warning',
        icon: isOffline.value ? 'wifi_off' : 'cloud_off',
        message: explanation.value,
    });
}

watch(
    isReadOnly,
    (readOnly) => {
        if (readOnly) {
            explain();
        }
    },
    { immediate: true },
);
</script>

<template>
    <q-chip
        v-if="isReadOnly"
        clickable
        dense
        color="warning"
        text-color="dark"
        :icon="isOffline ? 'wifi_off' : 'cloud_off'"
        :aria-label="explanation"
        data-test="offline-indicator"
        @click="explain"
    >
        <span v-if="!$q.screen.xs">{{
            isOffline ? __('Offline') : __('Not up to date')
        }}</span>
        <q-tooltip>{{ explanation }}</q-tooltip>
    </q-chip>
</template>
