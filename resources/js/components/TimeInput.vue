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
 * A time of day as "HH:mm" on a 24-hour clock, typed or picked with Quasar's time picker. Unlike the browser's own
 * time input, it doesn't follow the browser's language (which can show "08:30 AM"), so it looks the same in Dutch
 * and English. Other attributes (label, error, error-message, data-test) go to the q-input.
 */
const value = defineModel<string>({ required: true });
</script>

<template>
    <q-input
        :model-value="value"
        outlined
        mask="##:##"
        @update:model-value="(input) => (value = String(input ?? ''))"
    >
        <template #append>
            <q-icon
                name="access_time"
                class="cursor-pointer"
                :aria-label="__('Pick a time')"
            >
                <q-popup-proxy
                    cover
                    transition-show="scale"
                    transition-hide="scale"
                >
                    <q-time v-model="value" mask="HH:mm" format24h>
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
