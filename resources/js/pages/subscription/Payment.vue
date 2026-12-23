<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { translatable } from '@/lib/i18n';
import { membershipModel } from '@/lib/membership';
import type { MembershipType } from '@/lib/membership';
import { toUrl, visitLink } from '@/lib/utils';
import { dashboard } from '@/routes';
import { payment } from '@/routes/subscription';

const props = defineProps<{
    subscription: {
        type: MembershipType;
        created_at: string | null;
    };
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
                    :label="__('Continue to dashboard')"
                    :href="toUrl(dashboard())"
                    @click="(e: Event) => visitLink(e, dashboard())"
                    data-test="continue-to-dashboard"
                />
            </q-card-actions>
        </q-card>
    </div>
</template>
