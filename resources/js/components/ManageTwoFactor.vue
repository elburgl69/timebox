<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

const enableForm = useForm({});
const disableForm = useForm({});

function enableTwoFactor(): void {
    enableForm.submit(enable(), {
        onSuccess: () => {
            showSetupModal.value = true;
        },
    });
}

function disableTwoFactor(): void {
    disableForm.submit(disable());
}

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <div v-if="canManageTwoFactor">
        <Heading
            variant="small"
            :title="__('Two-factor authentication')"
            :description="__('Manage your two-factor authentication settings')"
        />

        <div v-if="!twoFactorEnabled" class="column items-start q-gutter-y-md">
            <p class="text-body2 text-muted q-mb-none">
                {{
                    __(
                        'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.',
                    )
                }}
            </p>

            <q-btn
                v-if="hasSetupData"
                unelevated
                no-caps
                color="primary"
                icon="verified_user"
                :label="__('Continue setup')"
                @click="showSetupModal = true"
            />
            <q-btn
                v-else
                unelevated
                no-caps
                color="primary"
                :label="__('Enable 2FA')"
                :loading="enableForm.processing"
                @click="enableTwoFactor"
            />
        </div>

        <div v-else class="column items-start q-gutter-y-md">
            <p class="text-body2 text-muted q-mb-none">
                {{
                    __(
                        'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.',
                    )
                }}
            </p>

            <q-btn
                unelevated
                no-caps
                color="negative"
                :label="__('Disable 2FA')"
                :loading="disableForm.processing"
                @click="disableTwoFactor"
            />

            <TwoFactorRecoveryCodes class="full-width" />
        </div>

        <TwoFactorSetupModal
            v-model:isOpen="showSetupModal"
            :requiresConfirmation="requiresConfirmation"
            :twoFactorEnabled="twoFactorEnabled"
        />
    </div>
</template>
