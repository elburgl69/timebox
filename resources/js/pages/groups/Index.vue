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
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { translatable } from '@/lib/i18n';
import { toUrl, visitLink } from '@/lib/utils';
import { index, show, store } from '@/routes/groups';
import type { GroupSummary } from '@/types';

defineProps<{
    /** The groups the user is a member of. */
    groups: GroupSummary[];
    /** Requirements 1.4 and 1.12: everyone on their own, in an organisation only with the right. */
    canCreateGroups: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: translatable('Groups'), href: index() }],
    },
});

/** The new group dialog. */
const isCreateOpen = ref(false);
const createForm = useForm({ name: '' });

/** Open the new group dialog with an empty name. */
function openCreate(): void {
    createForm.reset();
    createForm.clearErrors();
    isCreateOpen.value = true;
}

/** Create a group with the name typed, with the user as its administrator. */
function create(): void {
    createForm.submit(store(), {
        onSuccess: () => {
            isCreateOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="__('Groups')" />

    <div class="groups-page">
        <div class="row items-center q-gutter-sm q-mb-md">
            <Heading
                class="col"
                :title="__('Groups')"
                :description="
                    __(
                        'Plan focus items together: you can assign them to the members of your groups',
                    )
                "
            />
            <q-btn
                v-if="canCreateGroups"
                unelevated
                no-caps
                color="primary"
                icon="group_add"
                :label="__('New group')"
                data-test="create-group"
                @click="openCreate"
            />
        </div>

        <q-list
            v-if="groups.length"
            bordered
            separator
            class="rounded-borders"
            data-test="groups"
        >
            <q-item
                v-for="group in groups"
                :key="group.id"
                clickable
                tag="a"
                :href="toUrl(show(group.id))"
                data-test="group"
                @click="(event: Event) => visitLink(event, show(group.id))"
            >
                <q-item-section avatar>
                    <q-icon name="groups" color="primary" />
                </q-item-section>
                <q-item-section>
                    <q-item-label class="text-weight-medium">{{
                        group.name
                    }}</q-item-label>
                    <q-item-label caption>{{
                        __('Members: :count', { count: group.memberCount })
                    }}</q-item-label>
                </q-item-section>
                <q-item-section v-if="group.isAdmin" side>
                    <q-badge
                        outline
                        color="primary"
                        :label="__('Administrator')"
                    />
                </q-item-section>
                <q-item-section side>
                    <q-icon name="chevron_right" />
                </q-item-section>
            </q-item>
        </q-list>

        <div v-else class="text-body2 text-muted" data-test="no-groups">
            {{ __('You are not in a group yet.') }}
        </div>

        <div
            v-if="!canCreateGroups"
            class="text-body2 text-muted q-mt-md"
            data-test="cannot-create-groups"
        >
            {{
                __(
                    'Your organisation has not given you the right to create groups. You can still join groups you are invited to.',
                )
            }}
        </div>

        <q-dialog v-model="isCreateOpen">
            <q-card style="width: 440px; max-width: 90vw">
                <q-form @submit="create">
                    <q-card-section>
                        <div class="text-h6">{{ __('New group') }}</div>
                        <div class="text-body2 text-muted">
                            {{
                                __(
                                    'You become its administrator, and can then invite people.',
                                )
                            }}
                        </div>
                    </q-card-section>
                    <q-card-section>
                        <q-input
                            v-model="createForm.name"
                            outlined
                            autofocus
                            maxlength="80"
                            :label="__('Name')"
                            :error="!!createForm.errors.name"
                            :error-message="createForm.errors.name"
                            data-test="group-name"
                        />
                    </q-card-section>
                    <q-card-actions align="right">
                        <q-btn
                            v-close-popup
                            flat
                            no-caps
                            :label="__('Cancel')"
                        />
                        <q-btn
                            type="submit"
                            unelevated
                            no-caps
                            color="primary"
                            :label="__('Create group')"
                            :loading="createForm.processing"
                            data-test="group-create-submit"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>
    </div>
</template>

<style scoped lang="scss">
.groups-page {
    max-width: 720px;
}
</style>
