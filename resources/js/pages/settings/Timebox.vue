<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import TimeboxSettingsController from '@/actions/App/Http/Controllers/Settings/TimeboxSettingsController';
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
    settings: TimeboxSettings;
    timezones: string[];
}>();

const form = useForm<TimeboxSettings>({ ...props.settings });
const { settings: timeboxSettings, errors } = useTimeboxSettings(form);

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
    </div>
</template>
