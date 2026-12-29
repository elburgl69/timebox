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
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import SectionNav from '@/components/SectionNav.vue';
import { translatable } from '@/lib/i18n';
import { edit as editOrganisationSettings } from '@/routes/organisation-settings';
import { index as organisationUsers } from '@/routes/organisation-users';
import type { NavItem, OrganisationReference } from '@/types';

/**
 * User admin, for organisation administrators: the members, and the organisation's settings. Someone who
 * administers several organisations switches between them here; the pages say which one they show.
 */
const page = usePage<{ organisation: OrganisationReference }>();

const organisationId = computed(() => page.props.organisation.id);
const administered = computed(() => page.props.auth.administeredOrganisations);

const navItems = computed<NavItem[]>(() => [
    {
        title: translatable('Users'),
        href: organisationUsers(organisationId.value),
        icon: 'group',
    },
    {
        title: translatable('Organisation settings'),
        href: editOrganisationSettings(organisationId.value),
        icon: 'tune',
    },
]);

/** Open the same page for another organisation the user administers. */
function switchOrganisation(id: number): void {
    router.visit(
        page.component === 'organisation/Settings'
            ? editOrganisationSettings(id)
            : organisationUsers(id),
    );
}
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

        <q-select
            v-if="administered.length > 1"
            :model-value="organisationId"
            :options="administered"
            option-value="id"
            option-label="name"
            emit-value
            map-options
            outlined
            dense
            :label="__('Organisation')"
            class="q-mb-lg"
            style="max-width: 360px"
            data-test="organisation-switcher"
            @update:model-value="switchOrganisation"
        />

        <div class="row q-col-gutter-x-xl q-col-gutter-y-md">
            <SectionNav
                class="col-12 col-md-auto"
                :items="navItems"
                :label="__('User admin')"
            />

            <section class="col-12 col-md" style="min-width: 0">
                <div class="column no-wrap q-gutter-y-xl">
                    <slot />
                </div>
            </section>
        </div>
    </div>
</template>
