<script setup lang="ts">
import { Passkeys } from '@laravel/passkeys';
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { onUnmounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';

const emit = defineEmits<{
    success: [];
}>();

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

    return [browser, os].filter(Boolean).join(' on ') || '';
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

const handleSubmit = async () => {
    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};

const handleCancel = () => {
    Passkeys.cancel();
    showForm.value = false;
    name.value = '';
};

onUnmounted(() => Passkeys.cancel());
</script>

<template>
    <div v-if="!isSupported" class="text-body2 text-muted">
        Passkeys are not supported in this browser.
    </div>

    <q-btn
        v-else-if="!showForm"
        outline
        no-caps
        color="primary"
        label="Add passkey"
        @click="showForm = true"
    />

    <q-card v-else flat bordered>
        <q-form class="q-pa-md q-gutter-y-md" @submit="handleSubmit">
            <q-input
                v-model="name"
                outlined
                label="Passkey name"
                placeholder="e.g., MacBook Pro, iPhone"
                hint="A name helps you identify this passkey later."
                autofocus
            />

            <InputError v-if="error" :message="error" />

            <div class="row q-gutter-sm">
                <q-btn
                    type="submit"
                    unelevated
                    no-caps
                    color="primary"
                    label="Register passkey"
                    :loading="isLoading"
                    :disable="!name.trim()"
                />
                <q-btn flat no-caps label="Cancel" @click="handleCancel" />
            </div>

            <div v-if="isLoading" class="text-body2 text-muted">
                Follow your browser's passkey prompt. If nothing appears, your
                browser may not support passkeys: try Chrome, Edge, Firefox or
                Safari.
            </div>
        </q-form>
    </q-card>
</template>
