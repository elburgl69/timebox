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
import { formatDate, translatable } from '@/lib/i18n';
import { accept, decline, index } from '@/routes/invitations';
import type { ReceivedInvitation } from '@/types';

defineProps<{
    /** The user's open invitations to organisations and groups. */
    invitations: ReceivedInvitation[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: translatable('Invitations'), href: index() }],
    },
});

/** One form for answering, so the buttons show which invitation is being answered. */
/**
 * One form for answering, so the buttons show which invitation is being answered. It has no fields: the server
 * reports an `invitation` error when the user can't accept.
 */
const answering = useForm<{ invitation?: string }>({});
let answeringId: number | null = null;

/** Accept or decline an invitation. */
function answer(invitation: ReceivedInvitation, accepting: boolean): void {
    answeringId = invitation.id;
    answering.submit(
        accepting ? accept(invitation.id) : decline(invitation.id),
        {
            preserveScroll: true,
        },
    );
}

/** Whether the answer to this invitation is being saved, so only its buttons show that. */
function isAnswering(invitation: ReceivedInvitation): boolean {
    return answering.processing && answeringId === invitation.id;
}
</script>

<template>
    <Head :title="__('Invitations')" />

    <div class="invitations-page">
        <Heading
            :title="__('Invitations')"
            :description="
                __('Organisations and groups that invited you to join them')
            "
        />

        <div
            v-if="answering.errors.invitation"
            class="text-negative text-body2 q-mb-md"
        >
            {{ answering.errors.invitation }}
        </div>

        <q-list
            v-if="invitations.length"
            bordered
            separator
            class="rounded-borders"
        >
            <q-item
                v-for="invitation in invitations"
                :key="invitation.id"
                data-test="received-invitation"
            >
                <q-item-section avatar>
                    <q-icon
                        :name="
                            invitation.kind === 'group'
                                ? 'groups'
                                : 'corporate_fare'
                        "
                        color="primary"
                    />
                </q-item-section>
                <q-item-section>
                    <q-item-label class="text-weight-medium">{{
                        invitation.kind === 'group'
                            ? __('Group :name', { name: invitation.name })
                            : invitation.name
                    }}</q-item-label>
                    <q-item-label caption>
                        {{
                            invitation.invitedBy
                                ? __('Invited by :name', {
                                      name: invitation.invitedBy,
                                  })
                                : __('Invited')
                        }}
                        ·
                        {{
                            invitation.isAdmin
                                ? __('as administrator')
                                : __('as member')
                        }}
                        ·
                        {{
                            __('valid until :date', {
                                date: formatDate(invitation.expiresAt),
                            })
                        }}
                    </q-item-label>
                </q-item-section>
                <q-item-section side>
                    <div class="row q-gutter-sm no-wrap">
                        <q-btn
                            flat
                            no-caps
                            :label="__('Decline')"
                            :disable="answering.processing"
                            data-test="received-invitation-decline"
                            @click="answer(invitation, false)"
                        />
                        <q-btn
                            unelevated
                            no-caps
                            color="primary"
                            :label="__('Accept')"
                            :loading="isAnswering(invitation)"
                            :disable="answering.processing"
                            data-test="received-invitation-accept"
                            @click="answer(invitation, true)"
                        />
                    </div>
                </q-item-section>
            </q-item>
        </q-list>

        <div v-else class="text-body2 text-muted" data-test="no-invitations">
            {{ __('You have no open invitations.') }}
        </div>
    </div>
</template>

<style scoped lang="scss">
.invitations-page {
    max-width: 720px;
}
</style>
