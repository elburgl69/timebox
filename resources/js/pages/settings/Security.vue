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
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { translatable } from '@/lib/i18n';
import { edit } from '@/routes/security';

type Props = {
    /**
     * The password rules in the HTML `passwordrules` format, so password managers suggest a password the server takes.
     */
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Security settings'),
                href: edit(),
            },
        ],
    },
});

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

/**
 * Change the password, after the server has checked the current one. The fields are emptied either way.
 */
function submit(): void {
    form.submit(SecurityController.update(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset(),
    });
}
</script>

<template>
    <Head :title="__('Security settings')" />

    <h1 class="sr-only">{{ __('Security settings') }}</h1>

    <div>
        <Heading
            variant="small"
            :title="__('Update password')"
            :description="
                __(
                    'Ensure your account is using a long, random password to stay secure',
                )
            "
        />

        <q-form class="q-gutter-y-md" @submit="submit">
            <PasswordInput
                v-model="form.current_password"
                :label="__('Current password')"
                autocomplete="current-password"
                :error="!!form.errors.current_password"
                :error-message="form.errors.current_password"
            />

            <PasswordInput
                v-model="form.password"
                :label="__('New password')"
                autocomplete="new-password"
                :passwordrules="props.passwordRules"
                :error="!!form.errors.password"
                :error-message="form.errors.password"
            />

            <PasswordInput
                v-model="form.password_confirmation"
                :label="__('Confirm password')"
                autocomplete="new-password"
                :passwordrules="props.passwordRules"
                :error="!!form.errors.password_confirmation"
                :error-message="form.errors.password_confirmation"
            />

            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                :label="__('Save')"
                :loading="form.processing"
                data-test="update-password-button"
            />
        </q-form>
    </div>

    <ManageTwoFactor
        :canManageTwoFactor="canManageTwoFactor"
        :requiresConfirmation="requiresConfirmation"
        :twoFactorEnabled="twoFactorEnabled"
    />

    <ManagePasskeys
        :canManagePasskeys="canManagePasskeys"
        :passkeys="passkeys"
    />
</template>
