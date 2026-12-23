<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import ApplicationSettingsController from '@/actions/App/Http/Controllers/Settings/ApplicationSettingsController';
import Heading from '@/components/Heading.vue';
import TimeboxSettingsFields from '@/components/TimeboxSettingsFields.vue';
import { translatable } from '@/lib/i18n';
import { useTimeboxSettings } from '@/lib/timeboxSettings';
import { edit } from '@/routes/application-settings';
import type { ApplicationSettings } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Application settings'),
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    settings: ApplicationSettings;
    timezones: string[];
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
    <Head :title="__('Application settings')" />

    <h1 class="sr-only">{{ __('Application settings') }}</h1>

    <q-form class="q-gutter-y-lg" @submit="submit">
        <div>
            <Heading
                variant="small"
                :title="__('Security and access')"
                :description="
                    __('Settings that apply to every user of the application')
                "
            />

            <q-list>
                <q-item tag="label" class="q-px-none">
                    <q-item-section>
                        <q-item-label>
                            {{ __('Require two-factor authentication') }}
                        </q-item-label>
                        <q-item-label caption>
                            {{
                                __(
                                    'Users without it are sent to the security settings to set it up',
                                )
                            }}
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
                        <q-item-label>{{
                            __('Allow new registrations')
                        }}</q-item-label>
                        <q-item-label caption>
                            {{
                                __('When off, the sign-up page is unavailable')
                            }}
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
                :title="__('Defaults for new users')"
                :description="
                    __(
                        'The timebox settings new users start with; they can change them later',
                    )
                "
            />

            <TimeboxSettingsFields
                v-model="newUserSettings"
                :errors="newUserErrors"
                :timezones="timezones"
                test-prefix="default"
            />
        </div>

        <div>
            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                :label="__('Save')"
                :loading="form.processing"
                data-test="update-application-settings-button"
            />
        </div>
    </q-form>
</template>
