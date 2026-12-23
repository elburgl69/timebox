<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { translatable } from '@/lib/i18n';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Appearance settings'),
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="__('Appearance settings')" />

    <h1 class="sr-only">{{ __('Appearance settings') }}</h1>

    <div>
        <Heading
            variant="small"
            :title="__('Appearance settings')"
            :description="__('Update the appearance settings for your account')"
        />
        <AppearanceTabs />
    </div>
</template>
