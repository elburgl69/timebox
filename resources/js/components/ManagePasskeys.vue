<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import Heading from '@/components/Heading.vue';
import PasskeyItem from '@/components/PasskeyItem.vue';
import PasskeyRegister from '@/components/PasskeyRegister.vue';
import type { Passkey } from '@/types/auth';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

withDefaults(defineProps<Props>(), {
    canManagePasskeys: false,
    passkeys: () => [],
});

const handleDelete = (id: number, onError: () => void) => {
    router.delete(destroy.url(id), {
        preserveScroll: true,
        onError,
    });
};

const handleRegisterSuccess = () => {
    router.reload();
};
</script>

<template>
    <div v-if="canManagePasskeys">
        <Heading
            variant="small"
            :title="__('Passkeys')"
            :description="__('Manage your passkeys for passwordless sign-in')"
        />

        <q-card flat bordered class="q-mb-md">
            <q-list v-if="passkeys.length" separator>
                <PasskeyItem
                    v-for="passkey in passkeys"
                    :key="passkey.id"
                    :passkey="passkey"
                    @remove="handleDelete"
                />
            </q-list>

            <q-card-section v-else class="column items-center q-py-xl">
                <q-icon name="key" size="md" class="text-muted q-mb-sm" />
                <div class="text-weight-medium">
                    {{ __('No passkeys yet') }}
                </div>
                <div class="text-body2 text-muted">
                    {{ __('Add a passkey to sign in without a password') }}
                </div>
            </q-card-section>
        </q-card>

        <PasskeyRegister @success="handleRegisterSuccess" />
    </div>
</template>
