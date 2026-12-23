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
