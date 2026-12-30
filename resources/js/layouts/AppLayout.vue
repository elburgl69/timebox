<!--
  Timebox
  Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)

  This program is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published
  by the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.

  This program is distributed in the hope that it will be useful,
  but WITHOUT ANY WARRANTY; without even the implied warranty of
  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  GNU Affero General Public License for more details.

  You should have received a copy of the GNU Affero General Public License
  along with this program.  If not, see <https://www.gnu.org/licenses/>.
-->

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { useQuasar } from 'quasar';
import { computed, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import DelegatedFocusItemsDialog from '@/components/DelegatedFocusItemsDialog.vue';
import LocaleOptions from '@/components/LocaleOptions.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import OfflineIndicator from '@/components/OfflineIndicator.vue';
import UserInfo from '@/components/UserInfo.vue';
import { useAppDrawer } from '@/composables/useAppDrawer';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { clearOfflineCalendar, useOffline } from '@/composables/useOffline';
import { usePwa } from '@/composables/usePwa';
import { forgetThisDevice } from '@/composables/useTimeboxAlarms';
import { translatable } from '@/lib/i18n';
import { toUrl, visitLink } from '@/lib/utils';
import { calendar, logout } from '@/routes';
import { index as groups } from '@/routes/groups';
import { index as invitations } from '@/routes/invitations';
import { index as organisationUsers } from '@/routes/organisation-users';
import { edit as editProfile } from '@/routes/profile';
import type { BreadcrumbItem, DrawerPanel, NavItem } from '@/types';

const props = defineProps<{
    /** Accepted for the pages that set them; the header's navigation shows where you are instead. */
    breadcrumbs?: BreadcrumbItem[];
    /** A page-specific panel in the drawer; the page teleports its content to #app-drawer-panel. */
    drawerPanel?: DrawerPanel;
    /**
     * The page is exactly as high as the window below the header, so a page that fills it (the calendar) never
     * scrolls, whatever the page padding and however much a mobile browser's bar takes.
     */
    fillHeight?: boolean;
}>();

const $q = useQuasar();
const page = usePage();
const user = computed(() => page.props.auth.user);
const { isCurrentOrParentUrl } = useCurrentUrl();
const { canInstall, install } = usePwa();

/**
 * The main navigation, in the header: user admin only for organisation administrators, opening the first
 * organisation they administer (its layout switches to the others). The calendar has no tab of its own: the
 * logo leads there.
 */
const navItems = computed<NavItem[]>(() => {
    const [firstAdministered] = page.props.auth.administeredOrganisations;

    return [
        {
            title: translatable('Groups'),
            href: groups(),
            icon: 'groups',
            section: '/groups',
        },
        ...(firstAdministered
            ? [
                  {
                      title: translatable('User admin'),
                      href: organisationUsers(firstAdministered.id),
                      icon: 'manage_accounts',
                      section: '/organisations/',
                  },
              ]
            : []),
    ];
});

/**
 * Whether a header tab belongs to the current page: its section (or else its link) is the current URL or above it.
 */
function isActive(item: NavItem): boolean {
    return isCurrentOrParentUrl(item.section ?? item.href);
}

const pendingInvitationCount = computed(
    () => page.props.auth.pendingInvitationCount,
);

/**
 * Focus items others delegated to the user wait in a popup until they accept or decline them. The badge opens
 * it; on the calendar it opens by itself when more are waiting than when it last did (kept for the browser
 * session), so closing it doesn't bring it back on every visit, but a new delegation does. Not while the app is
 * read-only offline: it opens once the connection is back.
 */
const pendingFocusItemCount = computed(
    () => page.props.auth.pendingFocusItemCount,
);
const isDelegatedDialogOpen = ref(false);
const DELEGATIONS_SEEN_KEY = 'delegated-focus-items-seen';
const { isReadOnly } = useOffline();

watch(
    [pendingFocusItemCount, () => page.component, isReadOnly],
    ([count, component, readOnly]) => {
        const seen = Number(sessionStorage.getItem(DELEGATIONS_SEEN_KEY) ?? 0);

        if (count < seen) {
            sessionStorage.setItem(DELEGATIONS_SEEN_KEY, String(count));
        } else if (count > seen && component === 'Calendar' && !readOnly) {
            sessionStorage.setItem(DELEGATIONS_SEEN_KEY, String(count));
            isDelegatedDialogOpen.value = true;
        }
    },
    { immediate: true },
);

/**
 * The drawer only holds a page's own panel (the calendar's month view and focus items), so it
 * is only shown on pages that have one. On mobile it slides over the page; on desktop it sits
 * next to it and can be hidden, which is remembered in a cookie.
 */
const isMobile = computed(() => $q.screen.lt.md);
const { visibleOnMobile: drawerVisibleOnMobile } = useAppDrawer();
const drawerVisibleOnDesktop = ref(page.props.sidebarOpen);

const drawerOpen = computed({
    get: () =>
        !!props.drawerPanel &&
        (isMobile.value
            ? drawerVisibleOnMobile.value
            : drawerVisibleOnDesktop.value),
    set: (open: boolean) => {
        if (isMobile.value) {
            drawerVisibleOnMobile.value = open;
        } else {
            drawerVisibleOnDesktop.value = open;
        }
    },
});

watch(drawerVisibleOnDesktop, (open) => {
    document.cookie = `sidebar_state=${open};path=/;max-age=${60 * 60 * 24 * 7};SameSite=Lax`;
});

/**
 * The height of a page that fills the window (`fillHeight`): QPage passes the header's height and the window's, which
 * follows a mobile browser's bar. Without the window's height yet, the viewport's.
 *
 * @param offset - The header's height in pixels.
 * @param height - The window's height in pixels.
 */
function fillWindow(offset = 0, height = 0): { height: string } {
    return {
        height:
            height > 0 ? `${height - offset}px` : `calc(100vh - ${offset}px)`,
    };
}

/** Show or hide the drawer with the page's own panel. */
function toggleDrawer(): void {
    drawerOpen.value = !drawerOpen.value;
}

/**
 * Log out, after emptying Inertia's cache of prefetched pages and the calendar kept for offline use, so none of the
 * user's pages can show afterwards. The calendar is emptied first, so that also happens offline. The device stops
 * getting the user's alarms, so on a shared device the next user doesn't get them.
 */
async function handleLogout(): Promise<void> {
    void clearOfflineCalendar();
    router.flushAll();
    await forgetThisDevice();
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
                    v-if="drawerPanel"
                    flat
                    round
                    dense
                    icon="menu"
                    class="q-mr-sm"
                    :aria-label="
                        __('Show or hide :panel', {
                            panel: __(drawerPanel.title),
                        })
                    "
                    data-test="drawer-toggle"
                    @click="toggleDrawer"
                />

                <a
                    :href="toUrl(calendar())"
                    class="app-header__home q-mr-md"
                    @click="(event: Event) => visitLink(event, calendar())"
                >
                    <AppLogo :show-name="!isMobile" />
                    <q-tooltip>{{ __('Calendar') }}</q-tooltip>
                </a>

                <!-- The main navigation: links styled as tabs, or one menu on narrow screens. -->
                <nav
                    v-if="!isMobile"
                    class="row no-wrap self-stretch"
                    :aria-label="__('Main navigation')"
                >
                    <q-btn
                        v-for="item in navItems"
                        :key="item.title"
                        flat
                        stretch
                        no-caps
                        :icon="item.icon"
                        :label="__(item.title)"
                        :href="toUrl(item.href)"
                        :class="[
                            'app-header__tab',
                            { 'app-header__tab--active': isActive(item) },
                        ]"
                        :aria-current="isActive(item) ? 'page' : undefined"
                        :data-test="`nav-${toUrl(item.href)}`"
                        @click="(event: Event) => visitLink(event, item.href)"
                    />
                </nav>
                <q-btn
                    v-else-if="navItems.length > 1"
                    flat
                    round
                    dense
                    icon="apps"
                    :aria-label="__('Main navigation')"
                    data-test="nav-menu"
                >
                    <q-menu>
                        <q-list style="min-width: 200px">
                            <q-item
                                v-for="item in navItems"
                                :key="item.title"
                                v-close-popup
                                clickable
                                tag="a"
                                :href="toUrl(item.href)"
                                :active="isActive(item)"
                                active-class="text-primary"
                                @click="
                                    (event: Event) =>
                                        visitLink(event, item.href)
                                "
                            >
                                <q-item-section avatar>
                                    <q-icon :name="item.icon" />
                                </q-item-section>
                                <q-item-section>{{
                                    __(item.title)
                                }}</q-item-section>
                            </q-item>
                        </q-list>
                    </q-menu>
                </q-btn>

                <q-space />

                <OfflineIndicator class="q-mr-xs" />
                <q-btn
                    v-if="pendingFocusItemCount > 0"
                    flat
                    round
                    dense
                    icon="assignment_ind"
                    class="q-mr-xs"
                    :aria-label="
                        __('Delegated to you: :count', {
                            count: pendingFocusItemCount,
                        })
                    "
                    data-test="delegated-focus-items-badge"
                    @click="isDelegatedDialogOpen = true"
                >
                    <q-badge color="negative" floating>{{
                        pendingFocusItemCount
                    }}</q-badge>
                    <q-tooltip>{{ __('Delegated to you') }}</q-tooltip>
                </q-btn>
                <q-btn
                    v-if="pendingInvitationCount > 0"
                    flat
                    round
                    dense
                    icon="mail"
                    class="q-mr-xs"
                    :href="toUrl(invitations())"
                    :aria-label="
                        __('Invitations: :count', {
                            count: pendingInvitationCount,
                        })
                    "
                    data-test="invitations-badge"
                    @click="(event: Event) => visitLink(event, invitations())"
                >
                    <q-badge color="negative" floating>{{
                        pendingInvitationCount
                    }}</q-badge>
                    <q-tooltip>{{ __('Invitations') }}</q-tooltip>
                </q-btn>
                <!-- On a phone the languages are in the user menu, which leaves the header room for its badges. -->
                <LocaleSwitcher v-if="!$q.screen.xs" class="q-mr-xs" />
                <q-btn
                    flat
                    no-caps
                    class="q-px-sm"
                    data-test="sidebar-menu-button"
                >
                    <UserInfo :user="user" :avatar-only="$q.screen.xs" />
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
                            <q-item
                                v-if="$page.props.sourceCodeUrl"
                                v-close-popup
                                clickable
                                tag="a"
                                :href="$page.props.sourceCodeUrl"
                                target="_blank"
                                rel="noopener"
                                data-test="source-code-menu-item"
                            >
                                <q-item-section avatar>
                                    <q-icon name="code" />
                                </q-item-section>
                                <q-item-section>{{
                                    __('Source code')
                                }}</q-item-section>
                            </q-item>
                            <q-item
                                v-if="canInstall"
                                v-close-popup
                                clickable
                                data-test="install-app-menu-item"
                                @click="install"
                            >
                                <q-item-section avatar>
                                    <q-icon
                                        :name="
                                            $q.platform.is.mobile
                                                ? 'install_mobile'
                                                : 'install_desktop'
                                        "
                                    />
                                </q-item-section>
                                <q-item-section>{{
                                    __('Install app')
                                }}</q-item-section>
                            </q-item>
                            <template v-if="$q.screen.xs">
                                <q-separator />
                                <q-item-label header>{{
                                    __('Language')
                                }}</q-item-label>
                                <LocaleOptions />
                            </template>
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

        <!-- Rendered on every page (closed when the page has no panel), so a page's <Teleport defer> always finds its target. -->
        <q-drawer
            v-model="drawerOpen"
            :behavior="isMobile ? 'mobile' : 'desktop'"
            bordered
            :width="288"
        >
            <q-item-label v-if="drawerPanel" header>
                {{ __(drawerPanel.title) }}
            </q-item-label>
            <div id="app-drawer-panel" data-test="drawer-panel" />
        </q-drawer>

        <q-page-container>
            <q-page padding :style-fn="fillHeight ? fillWindow : undefined">
                <slot />
            </q-page>
        </q-page-container>

        <DelegatedFocusItemsDialog v-model="isDelegatedDialogOpen" />
    </q-layout>
</template>

<style scoped lang="scss">
.app-header__home {
    color: inherit;
    text-decoration: none;
}

/* The navigation links look like tabs: the current one is underlined in the brand colour. */
.app-header__tab {
    border-bottom: 2px solid transparent;
    border-radius: 0;
}

.app-header__tab--active {
    color: var(--q-primary);
    border-bottom-color: var(--q-primary);
}

/* The brand colour is too dark to read on the dark header: keep the text light there. */
.body--dark .app-header__tab--active {
    color: inherit;
}
</style>
