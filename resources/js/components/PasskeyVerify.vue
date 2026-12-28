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
import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import InputError from '@/components/InputError.vue';

type Props = {
    /**
     * Where the passkey options come from and the signed response goes: the passkey login routes without them;
     * the password confirmation page passes its own.
     */
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    /** The button text; "Sign in with a passkey" without one. */
    label?: string;
    /** The button text while the browser waits for the passkey; "Authenticating..." without one. */
    loadingLabel?: string;
    /** The text in the line under the button; "Or continue with email" without one. */
    separator?: string;
};

const props = defineProps<Props>();

const { verify, isLoading, error, isSupported } = usePasskeyVerify({
    ...(props.routes
        ? {
              routes: {
                  options: props.routes.options.url,
                  submit: props.routes.submit.url,
              },
          }
        : {}),
    onSuccess: (response) => {
        router.visit(response.redirect ?? '/calendar');
    },
});
</script>

<template>
    <div v-if="isSupported">
        <q-btn
            outline
            no-caps
            class="full-width"
            icon="key"
            :loading="isLoading"
            :label="
                isLoading
                    ? (props.loadingLabel ?? __('Authenticating...'))
                    : (props.label ?? __('Sign in with a passkey'))
            "
            @click="verify"
        />

        <div v-if="error" class="text-center q-mt-sm">
            <InputError :message="error" />
        </div>

        <div class="row items-center q-my-lg">
            <q-separator class="col" />
            <span class="q-px-sm text-caption text-uppercase text-muted">
                {{ props.separator ?? __('Or continue with email') }}
            </span>
            <q-separator class="col" />
        </div>
    </div>
</template>
