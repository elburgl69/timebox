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
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { translatable } from '@/lib/i18n';
import { membershipModel } from '@/lib/membership';
import type { MembershipType } from '@/lib/membership';
import { toUrl, visitLink } from '@/lib/utils';
import { calendar } from '@/routes';
import { payment } from '@/routes/subscription';

const props = defineProps<{
    /**
     * The unpaid subscription recorded at registration: its membership and the day it was made (YYYY-MM-DD).
     */
    subscription: {
        type: MembershipType;
        created_at: string | null;
    };
    /**
     * The name of the group or organisation made at registration; null for a personal membership.
     */
    membershipName: string | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Payment'),
                href: payment(),
            },
        ],
    },
});

const model = computed(() => membershipModel(props.subscription.type));
</script>

<template>
    <Head :title="__('Payment')" />

    <div class="row justify-center">
        <q-card flat bordered class="col-12 col-md-8 col-lg-6">
            <q-card-section>
                <div class="text-h6">
                    {{ __('Complete your subscription') }}
                </div>
                <div class="text-body2 text-muted">
                    {{
                        __(
                            'Your account has been created. Pay for your subscription to start using Timebox.',
                        )
                    }}
                </div>
            </q-card-section>

            <q-separator />

            <q-list>
                <q-item>
                    <q-item-section avatar>
                        <q-icon :name="model.icon" color="primary" />
                    </q-item-section>
                    <q-item-section>
                        <q-item-label>{{ __(model.title) }}</q-item-label>
                        <q-item-label caption>
                            {{ __(model.description) }}
                        </q-item-label>
                    </q-item-section>
                </q-item>
                <q-item v-if="membershipName">
                    <q-item-section avatar>
                        <q-icon name="badge" />
                    </q-item-section>
                    <q-item-section>
                        <q-item-label caption>{{ __('Name') }}</q-item-label>
                        <q-item-label>{{ membershipName }}</q-item-label>
                    </q-item-section>
                </q-item>
            </q-list>

            <q-card-section>
                <q-banner rounded class="bg-info text-white">
                    <template #avatar>
                        <q-icon name="info" />
                    </template>
                    {{
                        __(
                            'Online payment is not available yet; your subscription is awaiting payment.',
                        )
                    }}
                </q-banner>
            </q-card-section>

            <q-card-actions align="right" class="q-pa-md">
                <q-btn
                    unelevated
                    no-caps
                    color="primary"
                    :label="__('Continue to calendar')"
                    :href="toUrl(calendar())"
                    @click="(e: Event) => visitLink(e, calendar())"
                    data-test="continue-to-calendar"
                />
            </q-card-actions>
        </q-card>
    </div>
</template>
