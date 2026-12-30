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
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { clearOfflineCalendar } from '@/composables/useOffline';
import { forgetThisDevice } from '@/composables/useTimeboxAlarms';
import { __, translatable } from '@/lib/i18n';
import { calendar, home, logout } from '@/routes';
import {
    accept,
    decline,
    register as registerThroughInvitation,
} from '@/routes/invitations';
import type { ReceivedInvitation } from '@/types';

/**
 * The page an invitation email's link opens. What it shows depends on `status`:
 * register (no account yet: choose a name and password), answer (signed in as the invited
 * person: accept or decline), wrongAccount (signed in as someone else), or invalid.
 */
const props = defineProps<{
    /** Which of the four cases above the page shows. */
    status: 'register' | 'answer' | 'wrongAccount' | 'invalid';
    /** The invitation; null when the link is invalid. */
    invitation: ReceivedInvitation | null;
    /** The token from the link, which the registration form sends back. */
    token: string;
    /**
     * The password rules in the HTML `passwordrules` format, so password managers suggest a password the server takes.
     */
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: translatable('Invitation'),
    },
});

const appName = usePage().props.name;

const form = useForm({
    name: '',
    password: '',
    password_confirmation: '',
});

/**
 * Create the account for the invited email address with the name and password typed, and join; the server
 * logs the new user in.
 */
function submit(): void {
    form.submit(registerThroughInvitation(props.token), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}

/** No fields: the server reports an `invitation` error when the user can't accept. */
const answering = useForm<{ invitation?: string }>({});

/** Accept or decline the invitation as the signed-in user. */
function answer(accepting: boolean): void {
    if (!props.invitation) {
        return;
    }

    answering.submit(
        accepting ? accept(props.invitation.id) : decline(props.invitation.id),
    );
}

/**
 * Log out, so the user can log in with the invited email address. Inertia's cache of prefetched pages and the
 * calendar kept for offline use are emptied first, and the device stops getting the user's alarms.
 */
async function signOut(): Promise<void> {
    void clearOfflineCalendar();
    router.flushAll();
    await forgetThisDevice();
    router.visit(logout());
}

/** Whole sentences per kind of invitation, so they translate well. */
const invitationText = computed(() => {
    const invitation = props.invitation;

    if (invitation === null) {
        return '';
    }

    const replacements = {
        inviter: invitation.invitedBy ?? '',
        name: invitation.name,
        app: appName,
    };

    if (invitation.kind === 'group') {
        return invitation.invitedBy
            ? __(
                  ':inviter invites you to join the group :name on :app.',
                  replacements,
              )
            : __(
                  'You are invited to join the group :name on :app.',
                  replacements,
              );
    }

    return invitation.invitedBy
        ? __(':inviter invites you to join :name on :app.', replacements)
        : __('You are invited to join :name on :app.', replacements);
});
</script>

<template>
    <Head :title="__('Invitation')" />

    <div v-if="status === 'invalid' || !invitation" class="q-gutter-y-md">
        <div class="text-body1" data-test="invitation-invalid">
            {{
                __(
                    'This invitation link no longer works: it was used, declined, revoked or has expired. Ask the administrator for a new invitation.',
                )
            }}
        </div>
        <div class="text-center">
            <TextLink :href="home()">{{ __('Go to the home page') }}</TextLink>
        </div>
    </div>

    <div v-else class="q-gutter-y-md">
        <div class="text-body1" data-test="invitation-text">
            {{ invitationText }}
            <span v-if="invitation.isAdmin">{{
                __('You will be one of its administrators.')
            }}</span>
        </div>

        <q-form
            v-if="status === 'register'"
            class="q-gutter-y-md"
            @submit="submit"
        >
            <div class="text-body2 text-muted">
                {{
                    __(
                        'Choose your name and a password to create your account.',
                    )
                }}
            </div>
            <q-input
                :model-value="invitation.email"
                outlined
                readonly
                type="email"
                :label="__('Email address')"
                :hint="__('The address the invitation was sent to')"
                data-test="invitation-email"
            />
            <q-input
                v-model="form.name"
                outlined
                :label="__('Name')"
                :placeholder="__('Full name')"
                autocomplete="name"
                autofocus
                :error="!!form.errors.name"
                :error-message="form.errors.name"
                data-test="invitation-name"
            />
            <PasswordInput
                v-model="form.password"
                :label="__('Password')"
                autocomplete="new-password"
                :passwordrules="passwordRules"
                :error="!!form.errors.password"
                :error-message="form.errors.password"
                data-test="invitation-password"
            />
            <PasswordInput
                v-model="form.password_confirmation"
                :label="__('Confirm password')"
                autocomplete="new-password"
                :passwordrules="passwordRules"
                :error="!!form.errors.password_confirmation"
                :error-message="form.errors.password_confirmation"
                data-test="invitation-password-confirmation"
            />
            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                class="full-width"
                :label="__('Create account and join')"
                :loading="form.processing"
                data-test="invitation-register"
            />
        </q-form>

        <template v-else-if="status === 'answer'">
            <div
                v-if="answering.errors.invitation"
                class="text-negative text-body2"
            >
                {{ answering.errors.invitation }}
            </div>
            <div class="row q-gutter-sm justify-end">
                <q-btn
                    flat
                    no-caps
                    :label="__('Decline')"
                    :disable="answering.processing"
                    data-test="invitation-decline"
                    @click="answer(false)"
                />
                <q-btn
                    unelevated
                    no-caps
                    color="primary"
                    :label="__('Accept')"
                    :loading="answering.processing"
                    data-test="invitation-accept"
                    @click="answer(true)"
                />
            </div>
            <div class="text-center">
                <TextLink :href="calendar()">{{
                    __('Back to the calendar')
                }}</TextLink>
            </div>
        </template>

        <template v-else>
            <div class="text-body2" data-test="invitation-wrong-account">
                {{
                    __(
                        'This invitation is for :email. Log out, then open the link again.',
                        { email: invitation.email },
                    )
                }}
            </div>
            <q-btn
                unelevated
                no-caps
                color="primary"
                class="full-width"
                :label="__('Log out')"
                @click="signOut"
            />
        </template>
    </div>
</template>
