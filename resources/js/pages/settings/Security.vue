<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { edit } from '@/routes/security';

type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Security settings',
                href: edit(),
            },
        ],
    },
});

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.submit(SecurityController.update(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Security settings" />

    <h1 class="sr-only">Security settings</h1>

    <div>
        <Heading
            variant="small"
            title="Update password"
            description="Ensure your account is using a long, random password to stay secure"
        />

        <q-form class="q-gutter-y-md" @submit="submit">
            <PasswordInput
                v-model="form.current_password"
                label="Current password"
                autocomplete="current-password"
                :error="!!form.errors.current_password"
                :error-message="form.errors.current_password"
            />

            <PasswordInput
                v-model="form.password"
                label="New password"
                autocomplete="new-password"
                :passwordrules="props.passwordRules"
                :error="!!form.errors.password"
                :error-message="form.errors.password"
            />

            <PasswordInput
                v-model="form.password_confirmation"
                label="Confirm password"
                autocomplete="new-password"
                :passwordrules="props.passwordRules"
                :error="!!form.errors.password_confirmation"
                :error-message="form.errors.password_confirmation"
            />

            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                label="Save"
                :loading="form.processing"
                data-test="update-password-button"
            />
        </q-form>
    </div>

    <ManageTwoFactor
        :canManageTwoFactor="canManageTwoFactor"
        :requiresConfirmation="requiresConfirmation"
        :twoFactorEnabled="twoFactorEnabled"
    />

    <ManagePasskeys
        :canManagePasskeys="canManagePasskeys"
        :passkeys="passkeys"
    />
</template>
