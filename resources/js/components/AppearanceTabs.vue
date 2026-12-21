<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

const { appearance, updateAppearance } = useAppearance();

const options: { value: Appearance; icon: string; label: string }[] = [
    { value: 'light', icon: 'light_mode', label: 'Light' },
    { value: 'dark', icon: 'dark_mode', label: 'Dark' },
    { value: 'system', icon: 'computer', label: 'System' },
];
</script>

<template>
    <q-btn-toggle
        :model-value="appearance"
        :options="options"
        no-caps
        unelevated
        rounded
        toggle-color="primary"
        @update:model-value="updateAppearance"
    />
</template>
