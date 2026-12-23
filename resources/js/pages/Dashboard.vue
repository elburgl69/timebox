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
        drawerPanel: {
            title: 'To-do items',
            icon: 'checklist',
        },
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <Teleport defer to="#app-drawer-panel">
        <q-list dense class="q-pb-md">
            <q-item v-for="n in 3" :key="n">
                <q-item-section>
                    <q-skeleton type="text" animation="none" />
                    <q-skeleton type="text" width="50%" animation="none" />
                </q-item-section>
            </q-item>
            <div class="text-caption text-muted q-px-md q-mt-sm">
                No to-do items yet.
            </div>
        </q-list>
    </Teleport>

    <q-card
        flat
        bordered
        class="dashboard-main column flex-center"
        data-test="dashboard-main"
    >
        <q-icon name="calendar_month" size="48px" class="text-muted" />
        <div class="text-body2 text-muted q-mt-sm">
            Your timebox calendar will appear here.
        </div>
    </q-card>
</template>

<style scoped lang="scss">
/* Fill the page: viewport minus the header (50px toolbar + 1px border) and q-page's 16px padding. */
.dashboard-main {
    min-height: calc(100vh - 51px - 32px);
}
</style>
