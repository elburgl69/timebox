<script setup lang="ts">
import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import InputError from '@/components/InputError.vue';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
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
        router.visit(response.redirect ?? '/dashboard');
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
