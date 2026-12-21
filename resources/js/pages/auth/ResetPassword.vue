<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import PasswordInput from '@/components/PasswordInput.vue';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Reset password',
        description: 'Please enter your new password below',
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.submit(update(), {
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Reset password" />

    <q-form class="q-gutter-y-md" @submit="submit">
        <q-input
            v-model="form.email"
            outlined
            readonly
            type="email"
            label="Email"
            autocomplete="email"
            :error="!!form.errors.email"
            :error-message="form.errors.email"
        />

        <PasswordInput
            v-model="form.password"
            label="Password"
            autocomplete="new-password"
            autofocus
            :passwordrules="passwordRules"
            :error="!!form.errors.password"
            :error-message="form.errors.password"
        />

        <PasswordInput
            v-model="form.password_confirmation"
            label="Confirm password"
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
            label="Reset password"
            :loading="form.processing"
            data-test="reset-password-button"
        />
    </q-form>
</template>
