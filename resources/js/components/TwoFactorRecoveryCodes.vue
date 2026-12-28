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
import { nextTick, onMounted, ref, useTemplateRef } from 'vue';
import AlertError from '@/components/AlertError.vue';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

const { recoveryCodesList, fetchRecoveryCodes, errors } = useTwoFactorAuth();
const isRecoveryCodesVisible = ref<boolean>(false);
const recoveryCodeSectionRef = useTemplateRef('recoveryCodeSectionRef');

const regenerateForm = useForm({});

/**
 * Show or hide the recovery codes. They are fetched first if they haven't been, and scrolled into view when
 * shown.
 */
const toggleRecoveryCodesVisibility = async () => {
    if (!isRecoveryCodesVisible.value && !recoveryCodesList.value.length) {
        await fetchRecoveryCodes();
    }

    isRecoveryCodesVisible.value = !isRecoveryCodesVisible.value;

    if (isRecoveryCodesVisible.value) {
        await nextTick();
        recoveryCodeSectionRef.value?.scrollIntoView({ behavior: 'smooth' });
    }
};

/** Replace the recovery codes with new ones, and show those. */
function regenerate(): void {
    regenerateForm.submit(regenerateRecoveryCodes(), {
        preserveScroll: true,
        onSuccess: () => fetchRecoveryCodes(),
    });
}

onMounted(async () => {
    if (!recoveryCodesList.value.length) {
        await fetchRecoveryCodes();
    }
});
</script>

<template>
    <q-card flat bordered>
        <q-card-section>
            <div class="text-subtitle1 text-weight-medium row items-center">
                <q-icon name="lock" size="xs" class="q-mr-sm" />
                {{ __('2FA recovery codes') }}
            </div>
            <div class="text-body2 text-muted">
                {{
                    __(
                        'Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.',
                    )
                }}
            </div>
        </q-card-section>

        <q-card-section class="q-pt-none">
            <div class="row q-gutter-sm">
                <q-btn
                    unelevated
                    no-caps
                    color="primary"
                    :icon="
                        isRecoveryCodesVisible ? 'visibility_off' : 'visibility'
                    "
                    :label="
                        isRecoveryCodesVisible
                            ? __('Hide recovery codes')
                            : __('View recovery codes')
                    "
                    @click="toggleRecoveryCodesVisibility"
                />
                <q-btn
                    v-if="isRecoveryCodesVisible && recoveryCodesList.length"
                    outline
                    no-caps
                    icon="refresh"
                    :label="__('Regenerate codes')"
                    :loading="regenerateForm.processing"
                    @click="regenerate"
                />
            </div>

            <q-slide-transition>
                <div v-show="isRecoveryCodesVisible">
                    <AlertError
                        v-if="errors?.length"
                        :errors="errors"
                        class="q-mt-md"
                    />
                    <div v-else class="q-mt-md">
                        <div
                            ref="recoveryCodeSectionRef"
                            class="q-pa-md rounded-borders bg-grey-2 text-dark"
                            style="font-family: monospace"
                        >
                            <template v-if="!recoveryCodesList.length">
                                <q-skeleton
                                    v-for="n in 8"
                                    :key="n"
                                    type="text"
                                />
                            </template>
                            <div
                                v-for="(code, index) in recoveryCodesList"
                                v-else
                                :key="index"
                            >
                                {{ code }}
                            </div>
                        </div>
                        <p class="text-caption text-muted q-mt-sm q-mb-none">
                            {{
                                __(
                                    'Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.',
                                )
                            }}
                        </p>
                    </div>
                </div>
            </q-slide-transition>
        </q-card-section>
    </q-card>
</template>
