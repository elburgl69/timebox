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
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import SectionNav from '@/components/SectionNav.vue';
import { translatable } from '@/lib/i18n';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editApplication } from '@/routes/application-settings';
import { edit as editCalendars } from '@/routes/calendar-connections';
import { index as organisationsIndex } from '@/routes/organisations';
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
              {
                  title: translatable('Organisations'),
                  href: organisationsIndex(),
                  icon: 'domain',
              },
          ]
        : []),
]);
</script>

<template>
    <div>
        <Heading
            :title="__('Settings')"
            :description="
                __('Manage your profile, calendar and account settings')
            "
        />

        <div class="row q-col-gutter-x-xl q-col-gutter-y-md">
            <SectionNav
                class="col-12 col-md-auto"
                :items="sidebarNavItems"
                :label="__('Settings')"
            />

            <section class="col-12 col-md" style="max-width: 640px">
                <div class="column q-gutter-y-xl">
                    <slot />
                </div>
            </section>
        </div>
    </div>
</template>
