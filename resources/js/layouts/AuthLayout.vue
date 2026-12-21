<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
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
                <div class="full-width" style="max-width: 400px">
                    <div class="column items-center q-mb-lg">
                        <Link
                            :href="home()"
                            class="q-mb-md"
                            style="text-decoration: none"
                            :aria-label="title"
                        >
                            <AppLogo :show-name="false" size="48px" />
                        </Link>
                        <h1 class="text-h6 q-my-none text-center">
                            {{ title }}
                        </h1>
                        <p
                            class="text-body2 text-muted text-center q-mt-sm q-mb-none"
                        >
                            {{ description }}
                        </p>
                    </div>

                    <slot />
                </div>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
