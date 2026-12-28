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
                :title="__('Organisations')"
                :description="
                    __(
                        'How invitations work, and how many members new organisations may have',
                    )
                "
            />

            <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                    <q-input
                        :model-value="form.invitation_valid_days"
                        outlined
                        type="number"
                        min="1"
                        max="90"
                        :label="__('Invitations are valid for (days)')"
                        :error="!!form.errors.invitation_valid_days"
                        :error-message="form.errors.invitation_valid_days"
                        data-test="invitation-valid-days"
                        @update:model-value="
                            (value: string | number | null) =>
                                (form.invitation_valid_days = Number(value))
                        "
                    />
                </div>
                <div class="col-12 col-sm-6">
                    <q-input
                        :model-value="form.default_organisation_seat_limit"
                        outlined
                        clearable
                        type="number"
                        min="1"
                        :label="__('Seats for new organisations')"
                        :hint="__('Leave empty for no limit')"
                        :error="!!form.errors.default_organisation_seat_limit"
                        :error-message="
                            form.errors.default_organisation_seat_limit
                        "
                        data-test="default-organisation-seat-limit"
                        @update:model-value="
                            (value: string | number | null) =>
                                (form.default_organisation_seat_limit =
                                    value === null || value === ''
                                        ? null
                                        : Number(value))
                        "
                    />
                </div>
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
