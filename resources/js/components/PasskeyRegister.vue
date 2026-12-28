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
import { Passkeys } from '@laravel/passkeys';
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { onUnmounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { __ } from '@/lib/i18n';

const emit = defineEmits<{
    /** A passkey was added. */
    success: [];
}>();

/**
 * A name for the new passkey from the browser and operating system, such as "Chrome on Mac"; just one of them
 * when the other isn't recognised, and empty when neither is.
 */
const getDefaultPasskeyName = () => {
    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    if (browser && os) {
        return __(':browser on :os', { browser, os });
    }

    return browser ?? os ?? '';
};

const name = ref(getDefaultPasskeyName());
const showForm = ref(false);

const { register, isLoading, error, isSupported } = usePasskeyRegister({
    onSuccess: () => {
        name.value = '';
        showForm.value = false;
        emit('success');
    },
});

/**
 * Add a passkey under the name typed, through the browser's passkey prompt. An empty name does nothing.
 */
const handleSubmit = async () => {
    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};

/** Cancel an open passkey prompt, and hide and empty the form. */
const handleCancel = () => {
    Passkeys.cancel();
    showForm.value = false;
    name.value = '';
};

onUnmounted(() => Passkeys.cancel());
</script>

<template>
    <div v-if="!isSupported" class="text-body2 text-muted">
        {{ __('Passkeys are not supported in this browser.') }}
    </div>

    <q-btn
        v-else-if="!showForm"
        outline
        no-caps
        color="primary"
        :label="__('Add passkey')"
        @click="showForm = true"
    />

    <q-card v-else flat bordered>
        <q-form class="q-pa-md q-gutter-y-md" @submit="handleSubmit">
            <q-input
                v-model="name"
                outlined
                :label="__('Passkey name')"
                :placeholder="__('e.g., MacBook Pro, iPhone')"
                :hint="__('A name helps you identify this passkey later.')"
                autofocus
            />

            <InputError v-if="error" :message="error" />

            <div class="row q-gutter-sm">
                <q-btn
                    type="submit"
                    unelevated
                    no-caps
                    color="primary"
                    :label="__('Register passkey')"
                    :loading="isLoading"
                    :disable="!name.trim()"
                />
                <q-btn
                    flat
                    no-caps
                    :label="__('Cancel')"
                    @click="handleCancel"
                />
            </div>

            <div v-if="isLoading" class="text-body2 text-muted">
                {{
                    __(
                        "Follow your browser's passkey prompt. If nothing appears, your browser may not support passkeys: try Chrome, Edge, Firefox or Safari.",
                    )
                }}
            </div>
        </q-form>
    </q-card>
</template>
