<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { translatable } from '@/lib/i18n';
import { toUrl, visitLink } from '@/lib/utils';
import { edit as editOrganisationSettings } from '@/routes/organisation-settings';
import { index as organisationUsers } from '@/routes/organisation-users';
import type { NavItem } from '@/types';

/** User admin, for organisation administrators: the members, and the organisation's settings. */
const navItems: NavItem[] = [
    {
        title: translatable('Users'),
        href: organisationUsers(),
        icon: 'group',
    },
    {
        title: translatable('Organisation settings'),
        href: editOrganisationSettings(),
        icon: 'tune',
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div>
        <Heading
            :title="__('User admin')"
            :description="
                __(
                    'Manage who belongs to your organisation and what they may do',
                )
            "
        />

        <div class="row q-col-gutter-xl">
            <nav class="col-12 col-md-auto" :aria-label="__('User admin')">
                <q-list dense style="min-width: 192px">
                    <q-item
                        v-for="item in navItems"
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

            <section class="col-12 col-md" style="min-width: 0">
                <div class="column no-wrap q-gutter-y-xl">
                    <slot />
                </div>
            </section>
        </div>
    </div>
</template>
