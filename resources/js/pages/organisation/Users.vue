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
import { Head, router, useForm } from '@inertiajs/vue3';
import { Notify, useQuasar } from 'quasar';
import type { QTableColumn } from 'quasar';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { __, formatDate } from '@/lib/i18n';
import {
    destroy as revokeInvitation,
    resend as resendInvitation,
    store as storeInvitation,
} from '@/routes/organisation-invitations';
import {
    destroy as removeMember,
    update as updateMember,
} from '@/routes/organisation-users';
import type {
    OrganisationInvitation,
    OrganisationMember,
    OrganisationSummary,
} from '@/types';

const props = defineProps<{
    /** The organisation, with its seats. */
    organisation: OrganisationSummary;
    /** Its members, with their rights. */
    members: OrganisationMember[];
    /**
     * Its invitations that have not been answered, expired ones included so they can be sent again.
     */
    invitations: OrganisationInvitation[];
}>();

const $q = useQuasar();

/** "3 of 10 seats used", or just the count without a limit (requirement 1.8). */
const seatsLabel = computed(() =>
    props.organisation.seatLimit === null
        ? __('Seats used: :count (no limit)', {
              count: props.organisation.seatsUsed,
          })
        : __(':used of :limit seats used', {
              used: props.organisation.seatsUsed,
              limit: props.organisation.seatLimit,
          }),
);

const seatsFull = computed(
    () =>
        props.organisation.seatLimit !== null &&
        props.organisation.seatsUsed >= props.organisation.seatLimit,
);

const memberColumns = computed<QTableColumn<OrganisationMember>[]>(() => [
    {
        name: 'name',
        label: __('Name'),
        field: 'name',
        align: 'left',
        sortable: true,
    },
    {
        name: 'email',
        label: __('Email address'),
        field: 'email',
        align: 'left',
        sortable: true,
    },
    {
        name: 'isAdmin',
        label: __('Administrator'),
        field: 'isAdmin',
        align: 'center',
    },
    {
        name: 'canCreateGroups',
        label: __('May create groups'),
        field: 'canCreateGroups',
        align: 'center',
    },
    {
        name: 'canInviteOutsiders',
        label: __('May invite outsiders'),
        field: 'canInviteOutsiders',
        align: 'center',
    },
    { name: 'actions', label: '', field: 'id', align: 'right' },
]);

const invitationColumns = computed<QTableColumn<OrganisationInvitation>[]>(
    () => [
        {
            name: 'email',
            label: __('Email address'),
            field: 'email',
            align: 'left',
        },
        { name: 'role', label: __('Role'), field: 'isAdmin', align: 'left' },
        {
            name: 'invitedBy',
            label: __('Invited by'),
            field: 'invitedBy',
            align: 'left',
        },
        {
            name: 'expiresAt',
            label: __('Valid until'),
            field: 'expiresAt',
            align: 'left',
        },
        { name: 'actions', label: '', field: 'id', align: 'right' },
    ],
);

/** Only the members and invitations reload after a change; the page keeps its state. */
const reloadOptions = {
    only: ['organisation', 'members', 'invitations', 'auth'],
    preserveScroll: true,
    preserveState: true,
};

/** Show the first error the server returned in a toast, or `fallback` when it returned none. */
function showErrors(errors: Record<string, string>, fallback: string): void {
    Notify.create({
        type: 'negative',
        message: Object.values(errors)[0] ?? fallback,
    });
}

/** The route parameters for a member of this organisation. */
function memberRoute(member: OrganisationMember) {
    return { organisation: props.organisation.id, user: member.id };
}

/** The route parameters for an invitation to this organisation. */
function invitationRoute(invitation: OrganisationInvitation) {
    return { organisation: props.organisation.id, invitation: invitation.id };
}

/**
 * Switch one of a member's rights: administrator, may create groups or may invite outsiders. The server
 * refuses to demote the last administrator.
 */
function setMember(
    member: OrganisationMember,
    field: 'is_admin' | 'can_create_groups' | 'can_invite_outsiders',
    value: boolean,
): void {
    router.visit(updateMember(memberRoute(member)), {
        ...reloadOptions,
        data: { [field]: value },
        onError: (errors) =>
            showErrors(errors, __('The member could not be updated.')),
    });
}

/**
 * Ask before removing a member (possibly the user) from the organisation, then remove them. Their account stays.
 */
function confirmRemove(member: OrganisationMember): void {
    $q.dialog({
        title: __('Remove from the organisation'),
        message: member.isMe
            ? __(
                  'Remove yourself from the organisation? You keep your account, but you can no longer manage the organisation.',
              )
            : __(
                  'Remove :name from the organisation? They keep their account and their own focus items.',
                  { name: member.name },
              ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Remove'),
        },
    }).onOk(() => {
        router.visit(removeMember(memberRoute(member)), {
            preserveScroll: true,
            onError: (errors) =>
                showErrors(errors, __('The member could not be removed.')),
        });
    });
}

/** The invite dialog. */
const isInviteOpen = ref(false);
const inviteForm = useForm({ email: '', is_admin: false });

/** Open the invite dialog, empty. */
function openInvite(): void {
    inviteForm.reset();
    inviteForm.clearErrors();
    isInviteOpen.value = true;
}

/**
 * Email an invitation to the address typed, to join as an administrator when that is switched on. It takes a
 * seat until it is accepted, declined or expires.
 */
function invite(): void {
    inviteForm.submit(storeInvitation(props.organisation.id), {
        ...reloadOptions,
        onSuccess: () => {
            isInviteOpen.value = false;
        },
    });
}

/** Send an invitation again, with a new link and expiry date; the old link stops working. */
function resend(invitation: OrganisationInvitation): void {
    router.visit(resendInvitation(invitationRoute(invitation)), {
        ...reloadOptions,
        onError: (errors) =>
            showErrors(errors, __('The invitation could not be sent.')),
    });
}

/** Ask before revoking an invitation, then revoke it; its link stops working. */
function confirmRevoke(invitation: OrganisationInvitation): void {
    $q.dialog({
        title: __('Revoke invitation'),
        message: __(
            'Revoke the invitation for :email? Its link stops working.',
            { email: invitation.email },
        ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Revoke'),
        },
    }).onOk(() => {
        router.visit(
            revokeInvitation(invitationRoute(invitation)),
            reloadOptions,
        );
    });
}
</script>

<template>
    <Head :title="__('User admin')" />

    <div>
        <div class="row items-center q-gutter-sm q-mb-md">
            <Heading
                variant="small"
                class="col-12 col-sm"
                :title="organisation.name"
                :description="seatsLabel"
            />
            <q-btn
                unelevated
                no-caps
                color="primary"
                icon="person_add"
                :label="__('Invite user')"
                :disable="seatsFull"
                data-test="invite-user"
                @click="openInvite"
            >
                <q-tooltip v-if="seatsFull">{{
                    __('All seats of your organisation are taken.')
                }}</q-tooltip>
            </q-btn>
        </div>
        <q-linear-progress
            v-if="organisation.seatLimit !== null"
            :value="organisation.seatsUsed / organisation.seatLimit"
            :color="seatsFull ? 'warning' : 'primary'"
            rounded
            size="6px"
            class="q-mb-lg"
            data-test="seats"
        />

        <q-table
            flat
            bordered
            class="table-cards-on-phones"
            :title="__('Members')"
            :rows="members"
            :columns="memberColumns"
            row-key="id"
            :pagination="{ rowsPerPage: 0 }"
            hide-pagination
            data-test="members"
        >
            <!-- The cells without a slot of their own, with their column's name for the cards on a phone. -->
            <template #body-cell="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    {{ cell.value }}
                </q-td>
            </template>
            <template #body-cell-name="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    {{ cell.row.name }}
                    <q-badge
                        v-if="cell.row.isMe"
                        outline
                        color="primary"
                        :label="__('You')"
                        class="q-ml-xs"
                    />
                </q-td>
            </template>
            <template #body-cell-isAdmin="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <q-toggle
                        :model-value="cell.row.isAdmin"
                        color="primary"
                        :aria-label="
                            __(':name is an administrator', {
                                name: cell.row.name,
                            })
                        "
                        data-test="member-admin"
                        @update:model-value="
                            (value: boolean) =>
                                setMember(cell.row, 'is_admin', value)
                        "
                    />
                </q-td>
            </template>
            <template #body-cell-canCreateGroups="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <div class="inline-block">
                        <q-toggle
                            :model-value="
                                cell.row.isAdmin || cell.row.canCreateGroups
                            "
                            :disable="cell.row.isAdmin"
                            color="primary"
                            :aria-label="
                                __(':name may create groups', {
                                    name: cell.row.name,
                                })
                            "
                            data-test="member-groups"
                            @update:model-value="
                                (value: boolean) =>
                                    setMember(
                                        cell.row,
                                        'can_create_groups',
                                        value,
                                    )
                            "
                        />
                        <q-tooltip v-if="cell.row.isAdmin">{{
                            __('Administrators may always do this')
                        }}</q-tooltip>
                    </div>
                </q-td>
            </template>
            <template #body-cell-canInviteOutsiders="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <div class="inline-block">
                        <q-toggle
                            :model-value="
                                cell.row.isAdmin || cell.row.canInviteOutsiders
                            "
                            :disable="cell.row.isAdmin"
                            color="primary"
                            :aria-label="
                                __(
                                    ':name may invite people outside the organisation to groups',
                                    { name: cell.row.name },
                                )
                            "
                            data-test="member-outsiders"
                            @update:model-value="
                                (value: boolean) =>
                                    setMember(
                                        cell.row,
                                        'can_invite_outsiders',
                                        value,
                                    )
                            "
                        />
                        <q-tooltip v-if="cell.row.isAdmin">{{
                            __('Administrators may always do this')
                        }}</q-tooltip>
                    </div>
                </q-td>
            </template>
            <template #body-cell-actions="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <q-btn
                        flat
                        round
                        dense
                        icon="person_remove"
                        color="negative"
                        :aria-label="
                            __('Remove :name from the organisation', {
                                name: cell.row.name,
                            })
                        "
                        data-test="member-remove"
                        @click="confirmRemove(cell.row)"
                    >
                        <q-tooltip>{{
                            __('Remove from the organisation')
                        }}</q-tooltip>
                    </q-btn>
                </q-td>
            </template>
        </q-table>

        <q-table
            v-if="invitations.length"
            flat
            bordered
            class="q-mt-lg table-cards-on-phones"
            :title="__('Invitations')"
            :rows="invitations"
            :columns="invitationColumns"
            row-key="id"
            :pagination="{ rowsPerPage: 0 }"
            hide-pagination
            data-test="invitations"
        >
            <!-- The cells without a slot of their own, with their column's name for the cards on a phone. -->
            <template #body-cell="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    {{ cell.value }}
                </q-td>
            </template>
            <template #body-cell-role="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    {{ cell.row.isAdmin ? __('Administrator') : __('Member') }}
                </q-td>
            </template>
            <template #body-cell-expiresAt="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <q-badge
                        v-if="cell.row.isExpired"
                        color="warning"
                        :label="__('Expired')"
                    />
                    <span v-else>{{ formatDate(cell.row.expiresAt) }}</span>
                </q-td>
            </template>
            <template #body-cell-actions="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <q-btn
                        flat
                        round
                        dense
                        icon="send"
                        :aria-label="
                            __('Send the invitation for :email again', {
                                email: cell.row.email,
                            })
                        "
                        data-test="invitation-resend"
                        @click="resend(cell.row)"
                    >
                        <q-tooltip>{{ __('Send again') }}</q-tooltip>
                    </q-btn>
                    <q-btn
                        flat
                        round
                        dense
                        icon="cancel"
                        color="negative"
                        :aria-label="
                            __('Revoke the invitation for :email', {
                                email: cell.row.email,
                            })
                        "
                        data-test="invitation-revoke"
                        @click="confirmRevoke(cell.row)"
                    >
                        <q-tooltip>{{ __('Revoke') }}</q-tooltip>
                    </q-btn>
                </q-td>
            </template>
        </q-table>

        <q-dialog v-model="isInviteOpen">
            <q-card style="width: 440px; max-width: 90vw">
                <q-form @submit="invite">
                    <q-card-section>
                        <div class="text-h6">{{ __('Invite user') }}</div>
                        <div class="text-body2 text-muted">
                            {{
                                __(
                                    'They get an email with a link to join. Without an account they choose a password; with one they accept the invitation.',
                                )
                            }}
                        </div>
                    </q-card-section>
                    <q-card-section class="q-gutter-y-md">
                        <q-input
                            v-model="inviteForm.email"
                            outlined
                            autofocus
                            type="email"
                            :label="__('Email address')"
                            :error="!!inviteForm.errors.email"
                            :error-message="inviteForm.errors.email"
                            data-test="invite-email"
                        />
                        <q-toggle
                            v-model="inviteForm.is_admin"
                            color="primary"
                            :label="__('Administrator of the organisation')"
                            data-test="invite-admin"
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
                            :label="__('Send invitation')"
                            :loading="inviteForm.processing"
                            data-test="invite-send"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>
    </div>
</template>
