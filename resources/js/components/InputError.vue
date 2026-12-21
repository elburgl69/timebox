<script setup lang="ts">
defineProps<{
    message?: string;
}>();
</script>

<template>
    <div v-show="message">
        <p class="text-caption text-negative q-my-none">
            {{ message }}
        </p>
    </div>
</template>
