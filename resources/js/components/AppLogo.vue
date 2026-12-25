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
        <!-- The application icon, also the favicon: a calendar with one time box in teal. -->
        <q-avatar :size="size" square>
            <img src="/favicon.svg" alt="" />
        </q-avatar>
        <span v-if="showName" class="q-ml-sm text-weight-bold ellipsis">
            {{ name }}
        </span>
    </div>
</template>
