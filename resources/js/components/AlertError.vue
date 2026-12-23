<script setup lang="ts">
import { computed } from 'vue';

type Props = {
    errors: string[];
    title?: string;
};

const props = defineProps<Props>();

const uniqueErrors = computed(() => Array.from(new Set(props.errors)));
</script>

<template>
    <q-banner rounded class="bg-negative text-white">
        <template #avatar>
            <q-icon name="error" />
        </template>
        <div class="text-weight-medium">
            {{ title ?? __('Something went wrong.') }}
        </div>
        <ul class="q-my-none q-pl-md text-body2">
            <li v-for="(error, index) in uniqueErrors" :key="index">
                {{ error }}
            </li>
        </ul>
    </q-banner>
</template>
