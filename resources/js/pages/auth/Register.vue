<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Create an account',
        description: 'Enter your details below to create your account',
    },
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.submit(store(), {
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Register" />

    <q-form class="q-gutter-y-md" @submit="submit">
        <q-input
            v-model="form.name"
            outlined
            label="Name"
            placeholder="Full name"
            autocomplete="name"
            autofocus
            :tabindex="1"
            :error="!!form.errors.name"
            :error-message="form.errors.name"
        />

        <q-input
            v-model="form.email"
            outlined
            type="email"
            label="Email address"
            placeholder="email@example.com"
            autocomplete="email"
            :tabindex="2"
            :error="!!form.errors.email"
            :error-message="form.errors.email"
        />

        <PasswordInput
            v-model="form.password"
            label="Password"
            autocomplete="new-password"
            :passwordrules="passwordRules"
            :tabindex="3"
            :error="!!form.errors.password"
            :error-message="form.errors.password"
        />

        <PasswordInput
            v-model="form.password_confirmation"
            label="Confirm password"
            autocomplete="new-password"
            :passwordrules="passwordRules"
            :tabindex="4"
            :error="!!form.errors.password_confirmation"
            :error-message="form.errors.password_confirmation"
        />

        <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            class="full-width"
            label="Create account"
            :tabindex="5"
            :loading="form.processing"
            data-test="register-user-button"
        />

        <div class="text-center text-body2 text-muted">
            Already have an account?
            <TextLink :href="login()" :tabindex="6">Log in</TextLink>
        </div>
    </q-form>
</template>
