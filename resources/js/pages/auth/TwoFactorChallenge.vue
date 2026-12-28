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
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import { translatable } from '@/lib/i18n';
import { store } from '@/routes/two-factor/login';
import type { TwoFactorConfigContent } from '@/types';

const showRecoveryInput = ref<boolean>(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

const authConfigContent = computed<TwoFactorConfigContent>(() => {
    if (showRecoveryInput.value) {
        return {
            title: translatable('Recovery code'),
            description: translatable(
                'Please confirm access to your account by entering one of your emergency recovery codes.',
            ),
            buttonText: translatable('login using an authentication code'),
        };
    }

    return {
        title: translatable('Authentication code'),
        description: translatable(
            'Enter the authentication code provided by your authenticator application.',
        ),
        buttonText: translatable('login using a recovery code'),
    };
});

watchEffect(() => {
    setLayoutProps({
        title: authConfigContent.value.title,
        description: authConfigContent.value.description,
    });
});

/**
 * Log in with the authentication code, or the recovery code when that field shows. A wrong code empties the field.
 */
function submit(): void {
    form.transform((data) =>
        showRecoveryInput.value
            ? { recovery_code: data.recovery_code }
            : { code: data.code },
    ).submit(store(), {
        onError: () => form.reset(),
    });
}

/** Switch between entering an authentication code and a recovery code, clearing both. */
function toggleRecoveryMode(): void {
    showRecoveryInput.value = !showRecoveryInput.value;
    form.clearErrors();
    form.reset();
}
</script>

<template>
    <Head :title="__('Two-factor authentication')" />

    <q-form class="q-gutter-y-md" @submit="submit">
        <q-input
            v-if="!showRecoveryInput"
            key="code"
            v-model="form.code"
            outlined
            :label="__('Authentication code')"
            mask="######"
            inputmode="numeric"
            autocomplete="one-time-code"
            input-class="text-center text-h6"
            autofocus
            :disable="form.processing"
            :error="!!form.errors.code"
            :error-message="form.errors.code"
        />
        <q-input
            v-else
            key="recovery_code"
            v-model="form.recovery_code"
            outlined
            :label="__('Recovery code')"
            :placeholder="__('Enter recovery code')"
            autofocus
            :error="!!form.errors.recovery_code"
            :error-message="form.errors.recovery_code"
        />

        <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            class="full-width"
            :label="__('Continue')"
            :loading="form.processing"
        />

        <div class="text-center text-body2 text-muted">
            <span>{{ __('or you can') }} </span>
            <button type="button" class="text-link" @click="toggleRecoveryMode">
                {{ __(authConfigContent.buttonText) }}
            </button>
        </div>
    </q-form>
</template>
