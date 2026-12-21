<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? 'q-mb-md' : 'q-mb-lg'">
        <h2
            class="q-my-none"
            :class="
                variant === 'small'
                    ? 'text-subtitle1 text-weight-medium'
                    : 'text-h6'
            "
        >
            {{ title }}
        </h2>
        <p v-if="description" class="text-body2 text-muted q-mb-none">
            {{ description }}
        </p>
    </header>
</template>
