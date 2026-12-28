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
import { __, formatDate, translatable } from '@/lib/i18n';
import { toUrl, visitLink } from '@/lib/utils';
import {
    destroy as revokeInvitation,
    resend as resendInvitation,
    store as storeInvitation,
} from '@/routes/group-invitations';
import {
    destroy as removeMember,
    update as updateMember,
} from '@/routes/group-members';
import { destroy as leaveGroup } from '@/routes/group-membership';
import {
    destroy as destroyGroup,
    index,
    update as updateGroup,
} from '@/routes/groups';
import type {
    GroupDetails,
    GroupMember,
    OrganisationInvitation,
} from '@/types';

/**
 * A group's page: every member sees who is in it and can leave; its administrators also invite
 * people, make members administrator, remove them, and rename or delete the group.
 */
const props = defineProps<{
    /** The group, with what the user may do in it. */
    group: GroupDetails;
    /** The group's members. */
    members: GroupMember[];
    /** Empty for members who don't manage the group. */
    invitations: OrganisationInvitation[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: translatable('Groups'), href: index() }],
    },
});

const $q = useQuasar();

const memberColumns = computed<QTableColumn<GroupMember>[]>(() => [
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
    ...(props.group.isAdmin
        ? [
              {
                  name: 'actions',
                  label: '',
                  field: 'id',
                  align: 'right',
              } as QTableColumn<GroupMember>,
          ]
        : []),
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

/** Only the group, members and invitations reload after a change; the page keeps its state. */
const reloadOptions = {
    only: ['group', 'members', 'invitations', 'auth'],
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

/** The route parameters for a member of this group. */
function memberRoute(member: GroupMember) {
    return { group: props.group.id, user: member.id };
}

/** The route parameters for an invitation to this group. */
function invitationRoute(invitation: OrganisationInvitation) {
    return { group: props.group.id, invitation: invitation.id };
}

/**
 * Make a member an administrator of the group, or not. The server refuses to demote the last administrator.
 */
function setAdmin(member: GroupMember, value: boolean): void {
    router.visit(updateMember(memberRoute(member)), {
        ...reloadOptions,
        data: { is_admin: value },
        onError: (errors) =>
            showErrors(errors, __('The member could not be updated.')),
    });
}

/**
 * Ask before removing a member from the group, then remove them. Their account and focus items stay.
 */
function confirmRemove(member: GroupMember): void {
    $q.dialog({
        title: __('Remove from the group'),
        message: __(
            'Remove :name from the group? They keep their account and their own focus items.',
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

/** Ask before leaving the group, then leave it. */
function confirmLeave(): void {
    $q.dialog({
        title: __('Leave group'),
        message: __(
            'Leave :group? You keep your account and your own focus items. To join again you need a new invitation.',
            { group: props.group.name },
        ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Leave'),
        },
    }).onOk(() => {
        router.visit(leaveGroup(props.group.id), {
            onError: (errors) =>
                showErrors(errors, __('You could not leave the group.')),
        });
    });
}

/** Ask before deleting the group, then delete it; its open invitations stop working. */
function confirmDelete(): void {
    $q.dialog({
        title: __('Delete group'),
        message: __(
            'Delete :group? Its members keep their accounts and their own focus items, and open invitations stop working.',
            { group: props.group.name },
        ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Delete'),
        },
    }).onOk(() => {
        router.visit(destroyGroup(props.group.id));
    });
}

/** The rename dialog. */
const isRenameOpen = ref(false);
const renameForm = useForm({ name: '' });

/** Open the rename dialog with the group's name. */
function openRename(): void {
    renameForm.clearErrors();
    renameForm.name = props.group.name;
    isRenameOpen.value = true;
}

/** Save the group's new name. */
function rename(): void {
    renameForm.submit(updateGroup(props.group.id), {
        ...reloadOptions,
        onSuccess: () => {
            isRenameOpen.value = false;
        },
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
 * Email an invitation to the address typed, to join as an administrator when that is switched on.
 */
function invite(): void {
    inviteForm.submit(storeInvitation(props.group.id), {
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
    <Head :title="group.name" />

    <div class="group-page">
        <q-btn
            flat
            dense
            no-caps
            icon="arrow_back"
            :label="__('All groups')"
            class="q-mb-sm"
            tag="a"
            :href="toUrl(index())"
            data-test="back-to-groups"
            @click="(event: Event) => visitLink(event, index())"
        />

        <div class="row items-center q-gutter-sm q-mb-md">
            <Heading
                class="col"
                :title="group.name"
                :description="__('Members: :count', { count: members.length })"
            />
            <q-btn
                v-if="group.isAdmin"
                unelevated
                no-caps
                color="primary"
                icon="person_add"
                :label="__('Invite user')"
                data-test="invite-user"
                @click="openInvite"
            />
            <q-btn
                flat
                round
                icon="more_vert"
                :aria-label="__('More actions')"
                data-test="group-menu"
            >
                <q-menu anchor="bottom right" self="top right">
                    <q-list style="min-width: 200px">
                        <q-item
                            v-if="group.isAdmin"
                            v-close-popup
                            clickable
                            data-test="group-rename"
                            @click="openRename"
                        >
                            <q-item-section avatar>
                                <q-icon name="edit" />
                            </q-item-section>
                            <q-item-section>{{ __('Rename') }}</q-item-section>
                        </q-item>
                        <q-item
                            v-close-popup
                            clickable
                            :disable="!group.canLeave"
                            data-test="group-leave"
                            @click="confirmLeave"
                        >
                            <q-item-section avatar>
                                <q-icon name="logout" />
                            </q-item-section>
                            <q-item-section>
                                <q-item-label>{{
                                    __('Leave group')
                                }}</q-item-label>
                                <q-item-label v-if="!group.canLeave" caption>{{
                                    __(
                                        'You are its only administrator: make someone else administrator first.',
                                    )
                                }}</q-item-label>
                            </q-item-section>
                        </q-item>
                        <q-item
                            v-if="group.isAdmin"
                            v-close-popup
                            clickable
                            class="text-negative"
                            data-test="group-delete"
                            @click="confirmDelete"
                        >
                            <q-item-section avatar>
                                <q-icon name="delete" color="negative" />
                            </q-item-section>
                            <q-item-section>{{
                                __('Delete group')
                            }}</q-item-section>
                        </q-item>
                    </q-list>
                </q-menu>
            </q-btn>
        </div>

        <q-table
            flat
            bordered
            :title="__('Members')"
            :rows="members"
            :columns="memberColumns"
            row-key="id"
            :pagination="{ rowsPerPage: 0 }"
            hide-pagination
            data-test="members"
        >
            <template #body-cell-name="cell">
                <q-td :props="cell">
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
                <q-td :props="cell">
                    <q-toggle
                        v-if="group.isAdmin"
                        :model-value="cell.row.isAdmin"
                        color="primary"
                        :aria-label="
                            __(':name is an administrator', {
                                name: cell.row.name,
                            })
                        "
                        data-test="member-admin"
                        @update:model-value="
                            (value: boolean) => setAdmin(cell.row, value)
                        "
                    />
                    <q-icon
                        v-else-if="cell.row.isAdmin"
                        name="check"
                        color="primary"
                        :aria-label="
                            __(':name is an administrator', {
                                name: cell.row.name,
                            })
                        "
                    />
                </q-td>
            </template>
            <template #body-cell-actions="cell">
                <q-td :props="cell">
                    <q-btn
                        v-if="!cell.row.isMe"
                        flat
                        round
                        dense
                        icon="person_remove"
                        color="negative"
                        :aria-label="
                            __('Remove :name from the group', {
                                name: cell.row.name,
                            })
                        "
                        data-test="member-remove"
                        @click="confirmRemove(cell.row)"
                    >
                        <q-tooltip>{{ __('Remove from the group') }}</q-tooltip>
                    </q-btn>
                </q-td>
            </template>
        </q-table>

        <q-table
            v-if="invitations.length"
            flat
            bordered
            class="q-mt-lg"
            :title="__('Invitations')"
            :rows="invitations"
            :columns="invitationColumns"
            row-key="id"
            :pagination="{ rowsPerPage: 0 }"
            hide-pagination
            data-test="invitations"
        >
            <template #body-cell-role="cell">
                <q-td :props="cell">
                    {{ cell.row.isAdmin ? __('Administrator') : __('Member') }}
                </q-td>
            </template>
            <template #body-cell-expiresAt="cell">
                <q-td :props="cell">
                    <q-badge
                        v-if="cell.row.isExpired"
                        color="warning"
                        :label="__('Expired')"
                    />
                    <span v-else>{{ formatDate(cell.row.expiresAt) }}</span>
                </q-td>
            </template>
            <template #body-cell-actions="cell">
                <q-td :props="cell">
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
                            :label="__('Administrator of the group')"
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

        <q-dialog v-model="isRenameOpen">
            <q-card style="width: 440px; max-width: 90vw">
                <q-form @submit="rename">
                    <q-card-section>
                        <div class="text-h6">{{ __('Rename group') }}</div>
                    </q-card-section>
                    <q-card-section>
                        <q-input
                            v-model="renameForm.name"
                            outlined
                            autofocus
                            maxlength="80"
                            :label="__('Name')"
                            :error="!!renameForm.errors.name"
                            :error-message="renameForm.errors.name"
                            data-test="group-rename-name"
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
                            :label="__('Save')"
                            :loading="renameForm.processing"
                            data-test="group-rename-submit"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>
    </div>
</template>

<style scoped lang="scss">
.group-page {
    max-width: 960px;
}
</style>
