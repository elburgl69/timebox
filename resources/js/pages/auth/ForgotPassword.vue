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
    status?: string;
}>();

const form = useForm({
    email: '',
});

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
