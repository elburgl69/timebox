<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { useQuasar } from 'quasar';
import { computed, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import UserInfo from '@/components/UserInfo.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { translatable } from '@/lib/i18n';
import { toUrl, visitLink } from '@/lib/utils';
import { dashboard, logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import type { BreadcrumbItem, DrawerPanel, NavItem } from '@/types';

const { breadcrumbs = [], drawerPanel } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
    /** A page-specific panel below the navigation; the page teleports its content to #app-drawer-panel. */
    drawerPanel?: DrawerPanel;
}>();

const $q = useQuasar();
const page = usePage();
const user = computed(() => page.props.auth.user);
const { isCurrentUrl } = useCurrentUrl();

const mainNavItems: NavItem[] = [
    {
        title: translatable('Calendar'),
        href: dashboard(),
        icon: 'calendar_month',
    },
];

/** On mobile the drawer slides over the page; on desktop it is always there and collapses to icons. */
const isMobile = computed(() => $q.screen.lt.md);
const drawerVisible = ref(false);
const drawerExpanded = ref(page.props.sidebarOpen);
const showDrawerLabels = computed(() => isMobile.value || drawerExpanded.value);

watch(drawerExpanded, (expanded) => {
    document.cookie = `sidebar_state=${expanded};path=/;max-age=${60 * 60 * 24 * 7};SameSite=Lax`;
});

function toggleDrawer(): void {
    if (isMobile.value) {
        drawerVisible.value = !drawerVisible.value;

        return;
    }

    drawerExpanded.value = !drawerExpanded.value;
}

function handleLogout(): void {
    router.flushAll();
    router.visit(logout());
}
</script>

<template>
    <q-layout view="hHh Lpr lff">
        <q-header
            bordered
            :class="
                $q.dark.isActive ? 'bg-dark text-white' : 'bg-white text-dark'
            "
        >
            <q-toolbar>
                <q-btn
                    flat
                    round
                    dense
                    icon="menu"
                    :aria-label="__('Toggle navigation')"
                    @click="toggleDrawer"
                />

                <q-breadcrumbs v-if="breadcrumbs.length" class="q-ml-md">
                    <q-breadcrumbs-el
                        v-for="(item, index) in breadcrumbs"
                        :key="index"
                        :label="__(item.title)"
                        :href="
                            index < breadcrumbs.length - 1
                                ? toUrl(item.href)
                                : undefined
                        "
                        @click="
                            (event: Event) =>
                                index < breadcrumbs.length - 1 &&
                                visitLink(event, item.href)
                        "
                    />
                </q-breadcrumbs>

                <q-space />

                <LocaleSwitcher class="q-mr-xs" />

                <q-btn
                    flat
                    no-caps
                    class="q-px-sm"
                    data-test="sidebar-menu-button"
                >
                    <UserInfo :user="user" />
                    <q-icon name="expand_more" size="xs" class="q-ml-xs" />

                    <q-menu anchor="bottom right" self="top right">
                        <q-list style="min-width: 240px">
                            <q-item>
                                <UserInfo :user="user" show-email />
                            </q-item>
                            <q-separator />
                            <q-item
                                v-close-popup
                                clickable
                                tag="a"
                                :href="toUrl(editProfile())"
                                @click="
                                    (event: Event) =>
                                        visitLink(event, editProfile())
                                "
                            >
                                <q-item-section avatar>
                                    <q-icon name="settings" />
                                </q-item-section>
                                <q-item-section>{{
                                    __('Settings')
                                }}</q-item-section>
                            </q-item>
                            <q-separator />
                            <q-item
                                v-close-popup
                                clickable
                                data-test="logout-button"
                                @click="handleLogout"
                            >
                                <q-item-section avatar>
                                    <q-icon name="logout" />
                                </q-item-section>
                                <q-item-section>{{
                                    __('Log out')
                                }}</q-item-section>
                            </q-item>
                        </q-list>
                    </q-menu>
                </q-btn>
            </q-toolbar>
        </q-header>

        <q-drawer
            v-model="drawerVisible"
            show-if-above
            bordered
            :mini="!isMobile && !drawerExpanded"
            :width="256"
        >
            <q-list padding>
                <q-item
                    clickable
                    tag="a"
                    :href="toUrl(dashboard())"
                    class="q-mb-sm"
                    @click="(event: Event) => visitLink(event, dashboard())"
                >
                    <AppLogo :show-name="showDrawerLabels" />
                </q-item>

                <q-item-label v-if="showDrawerLabels" header>
                    {{ __('Platform') }}
                </q-item-label>

                <q-item
                    v-for="item in mainNavItems"
                    :key="item.title"
                    clickable
                    tag="a"
                    :href="toUrl(item.href)"
                    :active="isCurrentUrl(item.href)"
                    active-class="text-primary"
                    @click="(event: Event) => visitLink(event, item.href)"
                >
                    <q-item-section avatar>
                        <q-icon :name="item.icon" />
                    </q-item-section>
                    <q-item-section>{{ __(item.title) }}</q-item-section>
                    <q-tooltip
                        v-if="!showDrawerLabels"
                        anchor="center right"
                        self="center left"
                    >
                        {{ __(item.title) }}
                    </q-tooltip>
                </q-item>
            </q-list>

            <template v-if="drawerPanel">
                <q-separator />

                <q-list v-if="!showDrawerLabels" padding>
                    <q-item
                        clickable
                        :aria-label="
                            __('Show :panel', { panel: __(drawerPanel.title) })
                        "
                        data-test="drawer-panel-expand"
                        @click="drawerExpanded = true"
                    >
                        <q-item-section avatar>
                            <q-icon :name="drawerPanel.icon" />
                        </q-item-section>
                        <q-tooltip anchor="center right" self="center left">
                            {{ __(drawerPanel.title) }}
                        </q-tooltip>
                    </q-item>
                </q-list>

                <q-item-label v-else header>
                    {{ __(drawerPanel.title) }}
                </q-item-label>
            </template>

            <!-- Kept in the DOM on every page, so a page's <Teleport defer> always finds its target. -->
            <div
                v-show="drawerPanel && showDrawerLabels"
                id="app-drawer-panel"
                data-test="drawer-panel"
            />
        </q-drawer>

        <q-page-container>
            <q-page padding>
                <slot />
            </q-page>
        </q-page-container>
    </q-layout>
</template>
