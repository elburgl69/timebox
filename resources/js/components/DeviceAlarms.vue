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
import { usePage } from '@inertiajs/vue3';
import { Notify } from 'quasar';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { useOffline } from '@/composables/useOffline';
import { useTimeboxAlarms } from '@/composables/useTimeboxAlarms';
import { __ } from '@/lib/i18n';

/**
 * Settings → Timebox: whether this device gets the alarm of a started time box when Timebox is in the background or
 * closed, with buttons to turn alarms on and to send a test alarm. Hidden when the server can't send alarms.
 */

const page = usePage();
const { pushStatus, enableAlarms, sendTestAlarm } = useTimeboxAlarms();
const { isReadOnly } = useOffline();
const isSending = ref(false);

const description = computed(
    () =>
        ({
            on: __(
                'This device gets the alarm of a started time box, also when Timebox is in the background or closed.',
            ),
            off: __(
                'This device only gets the alarm of a started time box while Timebox is open.',
            ),
            blocked: __(
                'Notifications are blocked for Timebox in this browser. Allow them in its site settings to get the alarm when Timebox is in the background.',
            ),
            unavailable: /iPhone|iPad/.test(navigator.userAgent)
                ? __(
                      'Add Timebox to your Home Screen to get the alarm of a started time box when Timebox is closed.',
                  )
                : __(
                      'This browser only gets the alarm of a started time box while Timebox is open.',
                  ),
        })[pushStatus.value],
);

/** Send a test alarm to the user's devices. */
async function test(): Promise<void> {
    isSending.value = true;

    try {
        await sendTestAlarm();
        Notify.create({ type: 'positive', message: __('Test alarm sent.') });
    } catch {
        Notify.create({
            type: 'negative',
            message: __('The test alarm could not be sent.'),
        });
    } finally {
        isSending.value = false;
    }
}
</script>

<template>
    <div v-if="page.props.webPushPublicKey" data-test="device-alarms">
        <Heading
            variant="small"
            :title="__('Alarms on this device')"
            :description="description"
        />
        <div class="row q-gutter-sm">
            <q-btn
                v-if="pushStatus === 'off'"
                unelevated
                no-caps
                color="primary"
                icon="notifications_active"
                :label="__('Turn on alarms')"
                :disable="isReadOnly"
                data-test="enable-alarms"
                @click="enableAlarms()"
            />
            <q-btn
                v-if="pushStatus === 'on'"
                outline
                no-caps
                color="primary"
                icon="alarm"
                :label="__('Send a test alarm')"
                :loading="isSending"
                :disable="isReadOnly"
                data-test="test-alarm"
                @click="test()"
            />
        </div>
    </div>
</template>
