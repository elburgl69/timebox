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
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { update } from '@/routes/organisation-settings';
import type { OrganisationReference, OrganisationSettings } from '@/types';

const props = defineProps<{
    /** The organisation whose settings these are. */
    organisation: OrganisationReference;
    /** Its name, and the rights new members start with. */
    settings: OrganisationSettings;
}>();

const form = useForm<OrganisationSettings>({ ...props.settings });

/** Save the organisation's settings. */
function submit(): void {
    form.submit(update(props.organisation.id), { preserveScroll: true });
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
                        'What members may do with groups; administrators may always create them and invite anyone',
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
                                'New members may invite people outside the organisation to groups',
                            )
                        }}</q-item-label>
                        <q-item-label caption>{{
                            __(
                                'The starting value for members who join; change it per member in Users. Without it, members only invite people of this organisation',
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
