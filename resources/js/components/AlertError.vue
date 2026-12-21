<script setup lang="ts">
import { computed } from 'vue';

type Props = {
    errors: string[];
    title?: string;
};

const props = withDefaults(defineProps<Props>(), {
    title: 'Something went wrong.',
});

const uniqueErrors = computed(() => Array.from(new Set(props.errors)));
</script>

<template>
    <q-banner rounded class="bg-negative text-white">
        <template #avatar>
            <q-icon name="error" />
        </template>
        <div class="text-weight-medium">{{ title }}</div>
        <ul class="q-my-none q-pl-md text-body2">
            <li v-for="(error, index) in uniqueErrors" :key="index">
                {{ error }}
            </li>
        </ul>
    </q-banner>
</template>
