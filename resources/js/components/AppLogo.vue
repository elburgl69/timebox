<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const { showName = true, size = '32px' } = defineProps<{
    showName?: boolean;
    size?: string;
}>();

const name = usePage().props.name;
</script>

<template>
    <div class="row items-center no-wrap">
        <q-avatar
            :size="size"
            rounded
            color="primary"
            text-color="white"
            icon="calendar_month"
        />
        <span v-if="showName" class="q-ml-sm text-weight-bold ellipsis">
            {{ name }}
        </span>
    </div>
</template>
