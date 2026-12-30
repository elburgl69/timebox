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
import { Head, useForm } from '@inertiajs/vue3';
import TimeboxSettingsController from '@/actions/App/Http/Controllers/Settings/TimeboxSettingsController';
import DeviceAlarms from '@/components/DeviceAlarms.vue';
import Heading from '@/components/Heading.vue';
import TimeboxSettingsFields from '@/components/TimeboxSettingsFields.vue';
import { translatable } from '@/lib/i18n';
import { useTimeboxSettings } from '@/lib/timeboxSettings';
import { edit } from '@/routes/timebox-settings';
import type { TimeboxSettings } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Timebox settings'),
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    /** The user's timebox settings (requirement 5.7). */
    settings: TimeboxSettings;
    /** The time zones to choose from (PHP's list, which the server validates against). */
    timezones: string[];
}>();

const form = useForm<TimeboxSettings>({ ...props.settings });
const { settings: timeboxSettings, errors } = useTimeboxSettings(form);

/** Save the timebox settings. */
function submit(): void {
    form.submit(TimeboxSettingsController.update(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="__('Timebox settings')" />

    <h1 class="sr-only">{{ __('Timebox settings') }}</h1>

    <div>
        <Heading
            variant="small"
            :title="__('Timebox')"
            :description="
                __('Choose how your timebox calendar looks and behaves')
            "
        />

        <q-form class="q-gutter-y-md" @submit="submit">
            <TimeboxSettingsFields
                v-model="timeboxSettings"
                :errors="errors"
                :timezones="timezones"
            />

            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                :label="__('Save')"
                :loading="form.processing"
                data-test="update-timebox-settings-button"
            />
        </q-form>

        <DeviceAlarms class="q-mt-xl" />
    </div>
</template>
