<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Email verification',
        description:
            'Please verify your email address by clicking on the link we just emailed to you.',
    },
});

defineProps<{
    status?: string;
}>();

const form = useForm({});

function resend(): void {
    form.submit(send());
}
</script>

<template>
    <Head title="Email verification" />

    <q-banner
        v-if="status === 'verification-link-sent'"
        rounded
        class="bg-green-1 text-positive q-mb-md text-center"
    >
        A new verification link has been sent to the email address you provided
        during registration.
    </q-banner>

    <div class="column items-center q-gutter-y-md">
        <q-btn
            unelevated
            no-caps
            color="primary"
            label="Resend verification email"
            :loading="form.processing"
            @click="resend"
        />

        <TextLink :href="logout()" as="button" class="text-body2">
            Log out
        </TextLink>
    </div>
</template>
