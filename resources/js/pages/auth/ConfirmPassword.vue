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
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { translatable } from '@/lib/i18n';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: translatable('Confirm password'),
        description: translatable(
            'This is a secure area of the application. Please confirm your password before continuing.',
        ),
    },
});

const form = useForm({
    password: '',
});

/** Confirm the password typed; the server then sends the user on to the page that asked for it. */
function submit(): void {
    form.submit(store(), {
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head :title="__('Confirm password')" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        :label="__('Confirm with passkey')"
        :loading-label="__('Confirming...')"
        :separator="__('Or confirm with password')"
    />

    <q-form class="q-gutter-y-md" @submit="submit">
        <PasswordInput
            v-model="form.password"
            :label="__('Password')"
            autocomplete="current-password"
            autofocus
            :error="!!form.errors.password"
            :error-message="form.errors.password"
        />

        <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            class="full-width"
            :label="__('Confirm password')"
            :loading="form.processing"
            data-test="confirm-password-button"
        />
    </q-form>
</template>
