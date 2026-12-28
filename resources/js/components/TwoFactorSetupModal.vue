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
import { copyToClipboard } from 'quasar';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import AlertError from '@/components/AlertError.vue';
import { useAppearance } from '@/composables/useAppearance';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { __ } from '@/lib/i18n';
import { confirm } from '@/routes/two-factor';
import type { TwoFactorConfigContent } from '@/types';

type Props = {
    /**
     * Whether a code from the authenticator app has to confirm two-factor authentication before it is on.
     */
    requiresConfirmation: boolean;
    /**
     * Whether two-factor authentication is already on; the dialog then shows the QR code and setup key only.
     */
    twoFactorEnabled: boolean;
};

const { resolvedAppearance } = useAppearance();

const props = defineProps<Props>();
/** Whether the dialog is open (`v-model:isOpen`). */
const isOpen = defineModel<boolean>('isOpen');

const { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } =
    useTwoFactorAuth();

const showVerificationStep = ref(false);
const copied = ref(false);
const codeInput = useTemplateRef('codeInput');

const form = useForm({
    code: '',
});

const modalConfig = computed<TwoFactorConfigContent>(() => {
    if (props.twoFactorEnabled) {
        return {
            title: __('Two-factor authentication enabled'),
            description: __(
                'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.',
            ),
            buttonText: __('Close'),
        };
    }

    if (showVerificationStep.value) {
        return {
            title: __('Verify authentication code'),
            description: __(
                'Enter the 6-digit code from your authenticator app',
            ),
            buttonText: __('Continue'),
        };
    }

    return {
        title: __('Enable two-factor authentication'),
        description: __(
            'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app',
        ),
        buttonText: __('Continue'),
    };
});

/**
 * The dialog's main button: go on to entering the code when it must be confirmed, otherwise close.
 */
const handleModalNextStep = () => {
    if (props.requiresConfirmation) {
        showVerificationStep.value = true;

        nextTick(() => codeInput.value?.focus());

        return;
    }

    clearSetupData();
    isOpen.value = false;
};

/** Copy the setup key to the clipboard, and show for a moment that it was copied. */
const copySetupKey = async () => {
    await copyToClipboard(manualSetupKey.value || '');
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
};

/**
 * Confirm two-factor authentication with the code typed, and close the dialog when the code is right.
 */
const confirmCode = () => {
    form.submit(confirm(), {
        errorBag: 'confirmTwoFactorAuthentication',
        onFinish: () => form.reset(),
        onSuccess: () => {
            isOpen.value = false;
        },
    });
};

/**
 * Put the dialog back at its first step with an empty code, after it closed. Once two-factor authentication
 * is on, the QR code and setup key are forgotten too.
 */
const resetModalState = () => {
    if (props.twoFactorEnabled) {
        clearSetupData();
    }

    showVerificationStep.value = false;
    form.reset();
    form.clearErrors();
};

watch(
    () => isOpen.value,
    async (isOpen) => {
        if (!isOpen) {
            resetModalState();

            return;
        }

        if (!qrCodeSvg.value) {
            await fetchSetupData();
        }
    },
);
</script>

<template>
    <q-dialog v-model="isOpen">
        <q-card style="width: 440px; max-width: 90vw">
            <q-card-section class="column items-center text-center">
                <q-avatar
                    size="48px"
                    color="grey-3"
                    text-color="grey-8"
                    icon="qr_code_scanner"
                    class="q-mb-md"
                />
                <div class="text-h6">{{ modalConfig.title }}</div>
                <p class="text-body2 text-muted q-mt-sm q-mb-none">
                    {{ modalConfig.description }}
                </p>
            </q-card-section>

            <q-card-section v-if="!showVerificationStep" class="q-gutter-y-md">
                <AlertError v-if="errors?.length" :errors="errors" />
                <template v-else>
                    <div class="flex flex-center">
                        <div
                            class="rounded-borders q-pa-md"
                            style="
                                width: 256px;
                                height: 256px;
                                border: 1px solid rgba(128, 128, 128, 0.3);
                            "
                        >
                            <div v-if="!qrCodeSvg" class="fit flex flex-center">
                                <q-spinner size="md" />
                            </div>
                            <div
                                v-else
                                class="fit flex flex-center"
                                :style="{
                                    filter:
                                        resolvedAppearance === 'dark'
                                            ? 'invert(1) brightness(1.5)'
                                            : undefined,
                                }"
                                v-html="qrCodeSvg"
                            />
                        </div>
                    </div>

                    <q-btn
                        unelevated
                        no-caps
                        color="primary"
                        class="full-width"
                        :label="modalConfig.buttonText"
                        @click="handleModalNextStep"
                    />

                    <div class="row items-center">
                        <q-separator class="col" />
                        <span class="q-px-sm text-caption text-muted">
                            {{ __('or, enter the code manually') }}
                        </span>
                        <q-separator class="col" />
                    </div>

                    <div
                        v-if="!manualSetupKey"
                        class="flex flex-center q-pa-md"
                    >
                        <q-spinner />
                    </div>
                    <q-input
                        v-else
                        outlined
                        readonly
                        dense
                        :model-value="manualSetupKey"
                    >
                        <template #append>
                            <q-btn
                                flat
                                round
                                dense
                                :icon="copied ? 'check' : 'content_copy'"
                                :color="copied ? 'positive' : undefined"
                                :aria-label="__('Copy setup key')"
                                @click="copySetupKey"
                            />
                        </template>
                    </q-input>
                </template>
            </q-card-section>

            <q-card-section v-else>
                <q-form class="q-gutter-y-md" @submit="confirmCode">
                    <q-input
                        ref="codeInput"
                        v-model="form.code"
                        outlined
                        :label="__('Authentication code')"
                        mask="######"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        input-class="text-center text-h6"
                        :disable="form.processing"
                        :error="!!form.errors.code"
                        :error-message="form.errors.code"
                    />

                    <div class="row q-gutter-sm">
                        <q-btn
                            outline
                            no-caps
                            class="col"
                            :label="__('Back')"
                            :disable="form.processing"
                            @click="showVerificationStep = false"
                        />
                        <q-btn
                            type="submit"
                            unelevated
                            no-caps
                            color="primary"
                            class="col"
                            :label="__('Confirm')"
                            :loading="form.processing"
                            :disable="form.code.length < 6"
                        />
                    </div>
                </q-form>
            </q-card-section>
        </q-card>
    </q-dialog>
</template>
