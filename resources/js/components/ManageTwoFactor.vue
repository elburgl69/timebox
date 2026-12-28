<!--
  Timebox
  Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)

  This program is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published
  by the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.

  This program is distributed in the hope that it will be useful,
  but WITHOUT ANY WARRANTY; without even the implied warranty of
  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  GNU Affero General Public License for more details.

  You should have received a copy of the GNU Affero General Public License
  along with this program.  If not, see <https://www.gnu.org/licenses/>.
-->

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    /** Whether Fortify's two-factor feature is on; without it the section isn't shown. */
    canManageTwoFactor?: boolean;
    /**
     * Whether a code from the authenticator app has to confirm two-factor authentication before it is on.
     */
    requiresConfirmation?: boolean;
    /** Whether the user has two-factor authentication on. */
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

/** Turn two-factor authentication on, and open the dialog with the QR code and setup key. */
function enableTwoFactor(): void {
    enableForm.submit(enable(), {
        onSuccess: () => {
            showSetupModal.value = true;
        },
    });
}

/** Turn two-factor authentication off. */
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
