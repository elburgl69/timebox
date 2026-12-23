<script setup lang="ts">
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { __ } from '@/lib/i18n';
import type { Appearance } from '@/types';

const { appearance, updateAppearance } = useAppearance();

const options = computed<{ value: Appearance; icon: string; label: string }[]>(
    () => [
        { value: 'light', icon: 'light_mode', label: __('Light') },
        { value: 'dark', icon: 'dark_mode', label: __('Dark') },
        { value: 'system', icon: 'computer', label: __('System') },
    ],
);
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
