<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { translatable } from '@/lib/i18n';
import { toUrl, visitLink } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editApplication } from '@/routes/application-settings';
import { edit as editCalendars } from '@/routes/calendar-connections';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { edit as editTimebox } from '@/routes/timebox-settings';
import type { NavItem } from '@/types';

const page = usePage();

const sidebarNavItems = computed<NavItem[]>(() => [
    {
        title: translatable('Profile'),
        href: editProfile(),
        icon: 'person',
    },
    {
        title: translatable('Timebox'),
        href: editTimebox(),
        icon: 'calendar_month',
    },
    {
        title: translatable('Connected calendars'),
        href: editCalendars(),
        icon: 'event',
    },
    {
        title: translatable('Security'),
        href: editSecurity(),
        icon: 'lock',
    },
    {
        title: translatable('Appearance'),
        href: editAppearance(),
        icon: 'palette',
    },
    ...(page.props.auth.canManageApplication
        ? [
              {
                  title: translatable('Application'),
                  href: editApplication(),
                  icon: 'admin_panel_settings',
              },
          ]
        : []),
]);

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div>
        <Heading
            :title="__('Settings')"
            :description="
                __('Manage your profile, calendar and account settings')
            "
        />

        <div class="row q-col-gutter-xl">
            <nav class="col-12 col-md-auto" :aria-label="__('Settings')">
                <q-list dense style="min-width: 192px">
                    <q-item
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        clickable
                        tag="a"
                        :href="toUrl(item.href)"
                        :active="isCurrentOrParentUrl(item.href)"
                        active-class="bg-primary text-white"
                        class="rounded-borders q-mb-xs"
                        @click="(event: Event) => visitLink(event, item.href)"
                    >
                        <q-item-section avatar style="min-width: 36px">
                            <q-icon :name="item.icon" size="xs" />
                        </q-item-section>
                        <q-item-section>{{ __(item.title) }}</q-item-section>
                    </q-item>
                </q-list>
            </nav>

            <section class="col-12 col-md" style="max-width: 640px">
                <div class="column q-gutter-y-xl">
                    <slot />
                </div>
            </section>
        </div>
    </div>
</template>
