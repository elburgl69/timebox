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
import { date } from 'quasar';
import { computed, ref, watch } from 'vue';
import { __, locale } from '@/lib/i18n';

/**
 * A date and time, typed or picked with Quasar's date and time pickers. The value is "YYYY-MM-DD HH:mm", as the
 * server takes it; the input shows it the way the current language writes it: "28-12-2026 14:30" in Dutch,
 * "2026-12-28 14:30" in English. Other attributes (label, clearable, error, error-message, data-test) go to the
 * q-input.
 */
const value = defineModel<string | null>({ required: true });

/** The format of the value. */
const VALUE_FORMAT = 'YYYY-MM-DD HH:mm';
const VALUE_PATTERN = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/;

const isDutch = computed(() => locale.value === 'nl');
const displayFormat = computed(() =>
    isDutch.value ? 'DD-MM-YYYY HH:mm' : VALUE_FORMAT,
);
const inputMask = computed(() =>
    isDutch.value ? '##-##-#### ##:##' : '####-##-## ##:##',
);
const hint = computed(() =>
    isDutch.value ? __('DD-MM-YYYY HH:MM') : __('YYYY-MM-DD HH:MM'),
);

/** What the input shows. */
const text = ref('');

/** Convert between the two formats; null when the text isn't a whole, existing date and time. */
function convert(input: string, from: string, to: string): string | null {
    const parsed = date.extractDate(input, from);
    const result = date.formatDate(parsed, to);

    return date.formatDate(parsed, from) === input ? result : null;
}

// Show the value in the current language's format, also after a pick or a change of language.
watch(
    [value, displayFormat],
    ([current]) => {
        text.value =
            current && VALUE_PATTERN.test(current)
                ? (convert(current, VALUE_FORMAT, displayFormat.value) ??
                  current)
                : (current ?? '');
    },
    { immediate: true },
);

/**
 * A complete date and time becomes the value; anything else is passed on as typed, so the server rejects it
 * rather than an earlier value being saved.
 */
function onInput(input: string | number | null): void {
    const typed = String(input ?? '');

    if (typed === '') {
        value.value = null;

        return;
    }

    value.value = convert(typed, displayFormat.value, VALUE_FORMAT) ?? typed;
}
</script>

<template>
    <q-input
        :model-value="text"
        outlined
        :mask="inputMask"
        :hint="hint"
        @update:model-value="onInput"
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
                        v-model="value"
                        :mask="VALUE_FORMAT"
                        :first-day-of-week="1"
                    >
                        <div class="row items-center justify-end">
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
                    <q-time v-model="value" :mask="VALUE_FORMAT" format24h>
                        <div class="row items-center justify-end">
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
</template>
