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
import TextLink from '@/components/TextLink.vue';
import { translatable } from '@/lib/i18n';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: translatable('Forgot password'),
        description: translatable(
            'Enter your email to receive a password reset link',
        ),
    },
});

defineProps<{
    /** A message from the server, such as that the reset link was sent. */
    status?: string;
}>();

const form = useForm({
    email: '',
});

/** Ask for a password reset link for the email address typed. */
function submit(): void {
    form.submit(email());
}
</script>

<template>
    <Head :title="__('Forgot password')" />

    <q-banner
        v-if="status"
        rounded
        class="bg-green-1 text-positive q-mb-md text-center"
    >
        {{ status }}
    </q-banner>

    <q-form class="q-gutter-y-md" @submit="submit">
        <q-input
            v-model="form.email"
            outlined
            type="email"
            :label="__('Email address')"
            placeholder="email@example.com"
            autocomplete="off"
            autofocus
            :error="!!form.errors.email"
            :error-message="form.errors.email"
        />

        <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            class="full-width"
            :label="__('Email password reset link')"
            :loading="form.processing"
            data-test="email-password-reset-link-button"
        />

        <div class="text-center text-body2 text-muted">
            {{ __('Or, return to') }}
            <TextLink :href="login()">{{ __('log in') }}</TextLink>
        </div>
    </q-form>
</template>
