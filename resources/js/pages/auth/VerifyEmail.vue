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
import TextLink from '@/components/TextLink.vue';
import { translatable } from '@/lib/i18n';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: translatable('Email verification'),
        description: translatable(
            'Please verify your email address by clicking on the link we just emailed to you.',
        ),
    },
});

defineProps<{
    /** `verification-link-sent` after a new verification link was sent. */
    status?: string;
}>();

const form = useForm({});

/** Send the verification email again. */
function resend(): void {
    form.submit(send());
}
</script>

<template>
    <Head :title="__('Email verification')" />

    <q-banner
        v-if="status === 'verification-link-sent'"
        rounded
        class="bg-green-1 text-positive q-mb-md text-center"
    >
        {{
            __(
                'A new verification link has been sent to the email address you provided during registration.',
            )
        }}
    </q-banner>

    <div class="column items-center q-gutter-y-md">
        <q-btn
            unelevated
            no-caps
            color="primary"
            :label="__('Resend verification email')"
            :loading="form.processing"
            @click="resend"
        />

        <TextLink :href="logout()" as="button" class="text-body2">
            {{ __('Log out') }}
        </TextLink>
    </div>
</template>
