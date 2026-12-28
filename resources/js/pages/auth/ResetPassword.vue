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
import PasswordInput from '@/components/PasswordInput.vue';
import { translatable } from '@/lib/i18n';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: translatable('Reset password'),
        description: translatable('Please enter your new password below'),
    },
});

const props = defineProps<{
    /** The token from the reset link, sent back with the new password. */
    token: string;
    /** The email address the reset link was sent to. */
    email: string;
    /**
     * The password rules in the HTML `passwordrules` format, so password managers suggest a password the server takes.
     */
    passwordRules: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

/** Set the new password; the server then sends the user to the login page. */
function submit(): void {
    form.submit(update(), {
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="__('Reset password')" />

    <q-form class="q-gutter-y-md" @submit="submit">
        <q-input
            v-model="form.email"
            outlined
            readonly
            type="email"
            :label="__('Email')"
            autocomplete="email"
            :error="!!form.errors.email"
            :error-message="form.errors.email"
        />

        <PasswordInput
            v-model="form.password"
            :label="__('Password')"
            autocomplete="new-password"
            autofocus
            :passwordrules="passwordRules"
            :error="!!form.errors.password"
            :error-message="form.errors.password"
        />

        <PasswordInput
            v-model="form.password_confirmation"
            :label="__('Confirm password')"
            autocomplete="new-password"
            :passwordrules="passwordRules"
            :error="!!form.errors.password_confirmation"
            :error-message="form.errors.password_confirmation"
        />

        <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            class="full-width"
            :label="__('Reset password')"
            :loading="form.processing"
            data-test="reset-password-button"
        />
    </q-form>
</template>
