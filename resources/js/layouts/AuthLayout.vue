<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import { home } from '@/routes';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <q-layout view="hHh lpr fff">
        <q-page-container>
            <q-page class="flex flex-center q-pa-md">
                <div class="absolute-top-right q-pa-md">
                    <LocaleSwitcher />
                </div>
                <div class="full-width" style="max-width: 400px">
                    <div class="column items-center q-mb-lg">
                        <Link
                            :href="home()"
                            class="q-mb-md"
                            style="text-decoration: none"
                            :aria-label="__(title)"
                        >
                            <AppLogo :show-name="false" size="48px" />
                        </Link>
                        <h1 class="text-h6 q-my-none text-center">
                            {{ __(title) }}
                        </h1>
                        <p
                            class="text-body2 text-muted text-center q-mt-sm q-mb-none"
                        >
                            {{ __(description) }}
                        </p>
                    </div>

                    <slot />
                </div>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
