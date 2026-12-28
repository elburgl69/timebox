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

/** The organisation the user belongs to, on the profile page, with a way to leave it. */
const props = defineProps<{
    organisation: { name: string; isAdmin: boolean; canLeave: boolean };
}>();

const $q = useQuasar();

function confirmLeave(): void {
    $q.dialog({
        title: __('Leave organisation'),
        message: __(
            'Leave :organisation? You keep your account and your own focus items. To join again you need a new invitation.',
            { organisation: props.organisation.name },
        ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Leave'),
        },
    }).onOk(() => router.visit(leave(), { preserveScroll: true }));
}
</script>

<template>
    <div>
        <Heading
            variant="small"
            :title="__('Organisation')"
            :description="
                organisation.isAdmin
                    ? __('You are an administrator of :organisation', {
                          organisation: organisation.name,
                      })
                    : __('You are a member of :organisation', {
                          organisation: organisation.name,
                      })
            "
        />

        <q-btn
            outline
            no-caps
            color="negative"
            icon="logout"
            :label="__('Leave organisation')"
            :disable="!organisation.canLeave"
            data-test="leave-organisation"
            @click="confirmLeave"
        />
        <div
            v-if="!organisation.canLeave"
            class="text-caption text-muted q-mt-sm"
        >
            {{
                __(
                    'You are its only administrator: make someone else administrator first.',
                )
            }}
        </div>
    </div>
</template>
