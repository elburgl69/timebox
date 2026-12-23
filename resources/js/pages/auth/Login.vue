<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { translatable } from '@/lib/i18n';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: translatable('Log in to your account'),
        description: translatable(
            'Enter your email and password below to log in',
        ),
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.submit(store(), {
        onSuccess: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="__('Log in')" />

    <q-banner
        v-if="status"
        rounded
        class="bg-green-1 text-positive q-mb-md text-center"
    >
        {{ status }}
    </q-banner>

    <PasskeyVerify />

    <q-form class="q-gutter-y-md" @submit="submit">
        <q-input
            v-model="form.email"
            outlined
            type="email"
            :label="__('Email address')"
            placeholder="email@example.com"
            autocomplete="email"
            autofocus
            :tabindex="1"
            :error="!!form.errors.email"
            :error-message="form.errors.email"
        />

        <div>
            <PasswordInput
                v-model="form.password"
                :label="__('Password')"
                autocomplete="current-password"
                :tabindex="2"
                :error="!!form.errors.password"
                :error-message="form.errors.password"
            />
            <div v-if="canResetPassword" class="text-right text-body2">
                <TextLink :href="request()" :tabindex="5">
                    {{ __('Forgot your password?') }}
                </TextLink>
            </div>
        </div>

        <q-checkbox
            v-model="form.remember"
            :label="__('Remember me')"
            :tabindex="3"
        />

        <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            class="full-width"
            :label="__('Log in')"
            :tabindex="4"
            :loading="form.processing"
            data-test="login-button"
        />

        <div
            v-if="$page.props.canRegister"
            class="text-center text-body2 text-muted"
        >
            {{ __("Don't have an account?") }}
            <TextLink :href="register()" :tabindex="5">
                {{ __('Sign up') }}
            </TextLink>
        </div>
    </q-form>
</template>
