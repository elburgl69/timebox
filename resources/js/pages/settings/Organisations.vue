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
import type { QTableColumn } from 'quasar';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import SeatLimitInput from '@/components/SeatLimitInput.vue';
import { __, formatDate, translatable } from '@/lib/i18n';
import {
    index,
    inviteAdministrator,
    store,
    update,
} from '@/routes/organisations';
import type { OrganisationOverview } from '@/types';

/**
 * The application administrator's overview of the organisations on the server: their seats (requirement
 * 1.8) and administrators. Members are managed by each organisation's own administrators, in User admin.
 */
const props = defineProps<{
    /** Every organisation on the server. */
    organisations: OrganisationOverview[];
    /** The seats a new organisation starts with; null is unlimited. */
    defaultSeatLimit: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: translatable('Organisations'), href: index() }],
    },
});

const search = ref('');

const columns = computed<QTableColumn<OrganisationOverview>[]>(() => [
    {
        name: 'name',
        label: __('Name'),
        field: 'name',
        align: 'left',
        sortable: true,
    },
    {
        name: 'memberCount',
        label: __('Members'),
        field: 'memberCount',
        align: 'right',
        sortable: true,
    },
    { name: 'seats', label: __('Seats'), field: 'seatsUsed', align: 'right' },
    {
        name: 'administrators',
        label: __('Administrators'),
        // What the search looks in: the administrators and who is invited.
        field: (organisation) =>
            [
                ...organisation.administrators,
                ...organisation.administratorInvitations.map(
                    (invitation) => invitation.email,
                ),
            ].join(' '),
        align: 'left',
    },
    { name: 'actions', label: '', field: 'id', align: 'right' },
]);

/** Whether all of the organisation's seats are taken, so nobody new can be invited. */
function isFull(organisation: OrganisationOverview): boolean {
    return (
        organisation.seatLimit !== null &&
        organisation.seatsUsed >= organisation.seatLimit
    );
}

const reloadOptions = { preserveScroll: true, preserveState: true };

/** The dialog for a new organisation. */
const isCreateOpen = ref(false);
const createForm = useForm<{
    name: string;
    seat_limit: number | null;
    administrator_email: string;
}>({
    name: '',
    seat_limit: props.defaultSeatLimit,
    administrator_email: '',
});

/** Open the new organisation dialog, empty but for the default seat limit. */
function openCreate(): void {
    createForm.reset();
    createForm.clearErrors();
    isCreateOpen.value = true;
}

/** Create the organisation without members, and email its first administrator an invitation. */
function create(): void {
    createForm.submit(store(), {
        ...reloadOptions,
        onSuccess: () => {
            isCreateOpen.value = false;
        },
    });
}

/** The dialog that renames an organisation or changes its seats. */
const isEditOpen = ref(false);
const edited = ref<OrganisationOverview | null>(null);
const editForm = useForm<{ name: string; seat_limit: number | null }>({
    name: '',
    seat_limit: null,
});

/** Open the edit dialog with the organisation's name and seat limit. */
function openEdit(organisation: OrganisationOverview): void {
    edited.value = organisation;
    editForm.clearErrors();
    editForm.name = organisation.name;
    editForm.seat_limit = organisation.seatLimit;
    isEditOpen.value = true;
}

/** Save the edited organisation's name and seat limit. */
function save(): void {
    if (edited.value === null) {
        return;
    }

    editForm.submit(update(edited.value.id), {
        ...reloadOptions,
        onSuccess: () => {
            isEditOpen.value = false;
        },
    });
}

/** Fewer seats than are taken is allowed, but nobody new can be invited then. */
const isBelowSeatsUsed = computed(
    () =>
        edited.value !== null &&
        editForm.seat_limit !== null &&
        editForm.seat_limit < edited.value.seatsUsed,
);

/** The dialog that invites an administrator. */
const isInviteOpen = ref(false);
const invitedTo = ref<OrganisationOverview | null>(null);
const inviteForm = useForm({ email: '' });

/** Open the dialog that invites an administrator to the organisation. */
function openInvite(organisation: OrganisationOverview): void {
    invitedTo.value = organisation;
    inviteForm.reset();
    inviteForm.clearErrors();
    isInviteOpen.value = true;
}

/** Email the address typed an invitation to become the organisation's administrator. */
function invite(): void {
    if (invitedTo.value === null) {
        return;
    }

    inviteForm.submit(inviteAdministrator(invitedTo.value.id), {
        ...reloadOptions,
        onSuccess: () => {
            isInviteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="__('Organisations')" />

    <div>
        <div class="row items-center q-gutter-sm q-mb-md">
            <Heading
                variant="small"
                class="col-12 col-sm"
                :title="__('Organisations')"
                :description="
                    __(
                        'Every organisation on this server, with its seats and administrators. Its administrators manage its members in User admin.',
                    )
                "
            />
            <q-btn
                unelevated
                no-caps
                color="primary"
                icon="add_business"
                :label="__('New organisation')"
                data-test="new-organisation"
                @click="openCreate"
            />
        </div>

        <q-table
            flat
            bordered
            class="table-cards-on-phones"
            :rows="organisations"
            :columns="columns"
            row-key="id"
            :filter="search"
            :pagination="{ rowsPerPage: 0 }"
            hide-pagination
            :no-data-label="__('There are no organisations yet.')"
            :no-results-label="__('No organisation matches your search.')"
            data-test="organisations"
        >
            <!-- The cells without a slot of their own, with their column's name for the cards on a phone. -->
            <template #body-cell="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    {{ cell.value }}
                </q-td>
            </template>
            <template #top-right>
                <q-input
                    v-model="search"
                    outlined
                    dense
                    clearable
                    debounce="300"
                    :placeholder="__('Search')"
                    :aria-label="__('Search organisations')"
                    data-test="organisation-search"
                >
                    <template #prepend>
                        <q-icon name="search" />
                    </template>
                </q-input>
            </template>
            <template #body-cell-seats="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <template v-if="cell.row.seatLimit === null">
                        {{
                            __(':used, no limit', { used: cell.row.seatsUsed })
                        }}
                    </template>
                    <q-badge
                        v-else-if="isFull(cell.row)"
                        color="warning"
                        text-color="dark"
                        :label="
                            __(':used of :limit', {
                                used: cell.row.seatsUsed,
                                limit: cell.row.seatLimit,
                            })
                        "
                    >
                        <q-tooltip>{{
                            __('All seats of :organisation are taken.', {
                                organisation: cell.row.name,
                            })
                        }}</q-tooltip>
                    </q-badge>
                    <template v-else>
                        {{
                            __(':used of :limit', {
                                used: cell.row.seatsUsed,
                                limit: cell.row.seatLimit,
                            })
                        }}
                    </template>
                </q-td>
            </template>
            <template #body-cell-administrators="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <div v-for="name in cell.row.administrators" :key="name">
                        {{ name }}
                    </div>
                    <div
                        v-for="invitation in cell.row.administratorInvitations"
                        :key="invitation.id"
                        class="text-muted"
                    >
                        {{
                            __('Invited: :email, valid until :date', {
                                email: invitation.email,
                                date: formatDate(invitation.expiresAt),
                            })
                        }}
                    </div>
                    <div
                        v-if="
                            cell.row.administrators.length === 0 &&
                            cell.row.administratorInvitations.length === 0
                        "
                        class="text-negative"
                    >
                        {{ __('No administrator') }}
                    </div>
                </q-td>
            </template>
            <template #body-cell-actions="cell">
                <q-td :props="cell" :data-label="cell.col.label">
                    <q-btn
                        flat
                        round
                        dense
                        icon="edit"
                        :aria-label="
                            __('Edit :organisation', {
                                organisation: cell.row.name,
                            })
                        "
                        data-test="organisation-edit"
                        @click="openEdit(cell.row)"
                    >
                        <q-tooltip>{{ __('Edit') }}</q-tooltip>
                    </q-btn>
                    <q-btn
                        flat
                        round
                        dense
                        icon="person_add"
                        :disable="isFull(cell.row)"
                        :aria-label="
                            __('Invite an administrator to :organisation', {
                                organisation: cell.row.name,
                            })
                        "
                        data-test="organisation-invite-administrator"
                        @click="openInvite(cell.row)"
                    >
                        <q-tooltip>{{
                            isFull(cell.row)
                                ? __('All seats of :organisation are taken.', {
                                      organisation: cell.row.name,
                                  })
                                : __('Invite administrator')
                        }}</q-tooltip>
                    </q-btn>
                </q-td>
            </template>
        </q-table>

        <q-dialog v-model="isCreateOpen">
            <q-card style="width: 440px; max-width: 90vw">
                <q-form @submit="create">
                    <q-card-section>
                        <div class="text-h6">{{ __('New organisation') }}</div>
                        <div class="text-body2 text-muted">
                            {{
                                __(
                                    'Its first administrator gets an email with a link to join. Without an account they choose a password; with one they accept the invitation.',
                                )
                            }}
                        </div>
                    </q-card-section>
                    <q-card-section class="q-gutter-y-md">
                        <q-input
                            v-model="createForm.name"
                            outlined
                            autofocus
                            :label="__('Name')"
                            :error="!!createForm.errors.name"
                            :error-message="createForm.errors.name"
                            data-test="organisation-name"
                        />
                        <SeatLimitInput
                            v-model="createForm.seat_limit"
                            :label="__('Seats')"
                            :error="!!createForm.errors.seat_limit"
                            :error-message="createForm.errors.seat_limit"
                            data-test="organisation-seat-limit"
                        />
                        <q-input
                            v-model="createForm.administrator_email"
                            outlined
                            type="email"
                            :label="
                                __('Email address of its first administrator')
                            "
                            :error="!!createForm.errors.administrator_email"
                            :error-message="
                                createForm.errors.administrator_email
                            "
                            data-test="organisation-administrator-email"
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
                            :label="__('Create and invite')"
                            :loading="createForm.processing"
                            data-test="organisation-create"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>

        <q-dialog v-model="isEditOpen">
            <q-card style="width: 440px; max-width: 90vw">
                <q-form @submit="save">
                    <q-card-section>
                        <div class="text-h6">
                            {{ __('Edit organisation') }}
                        </div>
                    </q-card-section>
                    <q-card-section class="q-gutter-y-md">
                        <q-input
                            v-model="editForm.name"
                            outlined
                            autofocus
                            :label="__('Name')"
                            :error="!!editForm.errors.name"
                            :error-message="editForm.errors.name"
                            data-test="organisation-name"
                        />
                        <SeatLimitInput
                            v-model="editForm.seat_limit"
                            :label="__('Seats')"
                            :error="!!editForm.errors.seat_limit"
                            :error-message="editForm.errors.seat_limit"
                            data-test="organisation-seat-limit"
                        />
                        <div
                            v-if="isBelowSeatsUsed"
                            class="row no-wrap items-start text-caption"
                            data-test="organisation-seats-below-used"
                        >
                            <q-icon
                                name="warning"
                                color="warning"
                                size="xs"
                                class="q-mr-sm"
                            />
                            <div>
                                {{
                                    __(
                                        ':count seats are in use. The members stay, but no one new can be invited until a seat is free.',
                                        { count: edited?.seatsUsed ?? 0 },
                                    )
                                }}
                            </div>
                        </div>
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
                            :loading="editForm.processing"
                            data-test="organisation-save"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>

        <q-dialog v-model="isInviteOpen">
            <q-card style="width: 440px; max-width: 90vw">
                <q-form @submit="invite">
                    <q-card-section>
                        <div class="text-h6">
                            {{ __('Invite administrator') }}
                        </div>
                        <div class="text-body2 text-muted">
                            {{
                                __(
                                    'They get an email with a link to become an administrator of :organisation.',
                                    { organisation: invitedTo?.name ?? '' },
                                )
                            }}
                        </div>
                    </q-card-section>
                    <q-card-section>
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
