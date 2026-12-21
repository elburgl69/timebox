<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="q-gutter-y-md">
        <div class="row q-col-gutter-md">
            <div v-for="n in 3" :key="n" class="col-12 col-md-4">
                <q-card flat bordered style="aspect-ratio: 16 / 9">
                    <q-skeleton square animation="none" class="fit" />
                </q-card>
            </div>
        </div>
        <q-card flat bordered style="min-height: 50vh">
            <q-skeleton
                square
                animation="none"
                class="fit"
                style="min-height: 50vh"
            />
        </q-card>
    </div>
</template>
