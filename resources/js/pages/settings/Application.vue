<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import ApplicationSettingsController from '@/actions/App/Http/Controllers/Settings/ApplicationSettingsController';
import Heading from '@/components/Heading.vue';
import TimeboxSettingsFields from '@/components/TimeboxSettingsFields.vue';
import { useTimeboxSettings } from '@/lib/timeboxSettings';
import { edit } from '@/routes/application-settings';
import type { ApplicationSettings } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Application settings',
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    settings: ApplicationSettings;
}>();

const form = useForm<ApplicationSettings>({ ...props.settings });
const { settings: newUserSettings, errors: newUserErrors } = useTimeboxSettings(
    form,
    'default_',
);

function submit(): void {
    form.submit(ApplicationSettingsController.update(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Application settings" />

    <h1 class="sr-only">Application settings</h1>

    <q-form class="q-gutter-y-lg" @submit="submit">
        <div>
            <Heading
                variant="small"
                title="Security and access"
                description="Settings that apply to every user of the application"
            />

            <q-list>
                <q-item tag="label" class="q-px-none">
                    <q-item-section>
                        <q-item-label>
                            Require two-factor authentication
                        </q-item-label>
                        <q-item-label caption>
                            Users without it are sent to the security settings
                            to set it up
                        </q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <q-toggle
                            v-model="form.require_two_factor"
                            color="primary"
                            data-test="require-two-factor"
                        />
                    </q-item-section>
                </q-item>
                <q-item tag="label" class="q-px-none">
                    <q-item-section>
                        <q-item-label>Allow new registrations</q-item-label>
                        <q-item-label caption>
                            When off, the sign-up page is unavailable
                        </q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <q-toggle
                            v-model="form.registration_open"
                            color="primary"
                            data-test="registration-open"
                        />
                    </q-item-section>
                </q-item>
            </q-list>
            <div
                v-if="
                    form.errors.require_two_factor ||
                    form.errors.registration_open
                "
                class="text-caption text-negative"
            >
                {{
                    form.errors.require_two_factor ??
                    form.errors.registration_open
                }}
            </div>
        </div>

        <div>
            <Heading
                variant="small"
                title="Defaults for new users"
                description="The timebox settings new users start with; they can change them later"
            />

            <TimeboxSettingsFields
                v-model="newUserSettings"
                :errors="newUserErrors"
                test-prefix="default"
            />
        </div>

        <div>
            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                label="Save"
                :loading="form.processing"
                data-test="update-application-settings-button"
            />
        </div>
    </q-form>
</template>
