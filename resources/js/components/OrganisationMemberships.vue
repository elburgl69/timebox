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
import { router } from '@inertiajs/vue3';
import { useQuasar } from 'quasar';
import Heading from '@/components/Heading.vue';
import { __ } from '@/lib/i18n';
import { destroy as leave } from '@/routes/organisation-membership';
import type { UserOrganisation } from '@/types';

/** The organisations the user belongs to, on the profile page, each with a way to leave it. */
defineProps<{
    /** The organisations, with whether the user administers them and may leave them. */
    organisations: UserOrganisation[];
}>();

const $q = useQuasar();

/**
 * Ask before leaving the organisation, then leave it. The account and the user's own focus items stay.
 */
function confirmLeave(organisation: UserOrganisation): void {
    $q.dialog({
        title: __('Leave organisation'),
        message: __(
            'Leave :organisation? You keep your account and your own focus items. To join again you need a new invitation.',
            { organisation: organisation.name },
        ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Leave'),
        },
    }).onOk(() =>
        router.visit(leave(organisation.id), { preserveScroll: true }),
    );
}
</script>

<template>
    <div>
        <Heading
            variant="small"
            :title="
                organisations.length > 1
                    ? __('Organisations')
                    : __('Organisation')
            "
        />

        <q-list bordered separator class="rounded-borders">
            <q-item
                v-for="organisation in organisations"
                :key="organisation.id"
                data-test="organisation-membership"
            >
                <q-item-section>
                    <q-item-label>{{ organisation.name }}</q-item-label>
                    <q-item-label caption>
                        {{
                            organisation.isAdmin
                                ? __(
                                      'You are an administrator of :organisation',
                                      {
                                          organisation: organisation.name,
                                      },
                                  )
                                : __('You are a member of :organisation', {
                                      organisation: organisation.name,
                                  })
                        }}
                    </q-item-label>
                    <q-item-label v-if="!organisation.canLeave" caption>
                        {{
                            __(
                                'You are its only administrator: make someone else administrator first.',
                            )
                        }}
                    </q-item-label>
                </q-item-section>
                <q-item-section side>
                    <q-btn
                        flat
                        no-caps
                        color="negative"
                        icon="logout"
                        :label="__('Leave')"
                        :aria-label="
                            __('Leave :organisation', {
                                organisation: organisation.name,
                            })
                        "
                        :disable="!organisation.canLeave"
                        data-test="leave-organisation"
                        @click="confirmLeave(organisation)"
                    />
                </q-item-section>
            </q-item>
        </q-list>
    </div>
</template>
