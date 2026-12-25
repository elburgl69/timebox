<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { translatable } from '@/lib/i18n';
import { edit, update } from '@/routes/organisation-settings';
import type { OrganisationSettings } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: translatable('Organisation settings'), href: edit() },
        ],
    },
});

const props = defineProps<{
    settings: OrganisationSettings;
}>();

const form = useForm<OrganisationSettings>({ ...props.settings });

function submit(): void {
    form.submit(update(), { preserveScroll: true });
}
</script>

<template>
    <Head :title="__('Organisation settings')" />

    <q-form class="q-gutter-y-lg" style="max-width: 640px" @submit="submit">
        <div>
            <Heading
                variant="small"
                :title="__('Organisation settings')"
                :description="
                    __('The name members see, and what they may do with groups')
                "
            />

            <q-input
                v-model="form.name"
                outlined
                maxlength="255"
                :label="__('Organisation name')"
                :error="!!form.errors.name"
                :error-message="form.errors.name"
                data-test="organisation-name"
            />
        </div>

        <div>
            <Heading
                variant="small"
                :title="__('Groups')"
                :description="
                    __(
                        'Groups are coming soon: these settings apply once members can create them',
                    )
                "
            />

            <q-list>
                <q-item tag="label" class="q-px-none">
                    <q-item-section>
                        <q-item-label>{{
                            __('New members may create groups')
                        }}</q-item-label>
                        <q-item-label caption>{{
                            __(
                                'The starting value for members who join; change it per member in Users',
                            )
                        }}</q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <q-toggle
                            v-model="form.members_can_create_groups"
                            color="primary"
                            data-test="members-can-create-groups"
                        />
                    </q-item-section>
                </q-item>
                <q-item tag="label" class="q-px-none">
                    <q-item-section>
                        <q-item-label>{{
                            __(
                                'Members may invite people outside the organisation to groups',
                            )
                        }}</q-item-label>
                        <q-item-label caption>{{
                            __(
                                'When off, groups only have members of this organisation',
                            )
                        }}</q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <q-toggle
                            v-model="form.members_can_invite_outsiders"
                            color="primary"
                            data-test="members-can-invite-outsiders"
                        />
                    </q-item-section>
                </q-item>
            </q-list>
        </div>

        <div>
            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                :label="__('Save')"
                :loading="form.processing"
                data-test="update-organisation-settings-button"
            />
        </div>
    </q-form>
</template>
