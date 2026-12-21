<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl, visitLink } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: editProfile(),
        icon: 'person',
    },
    {
        title: 'Security',
        href: editSecurity(),
        icon: 'lock',
    },
    {
        title: 'Appearance',
        href: editAppearance(),
        icon: 'palette',
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div>
        <Heading
            title="Settings"
            description="Manage your profile and account settings"
        />

        <div class="row q-col-gutter-xl">
            <nav class="col-12 col-md-auto" aria-label="Settings">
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
                        <q-item-section>{{ item.title }}</q-item-section>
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
