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
import { router } from '@inertiajs/vue3';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import Heading from '@/components/Heading.vue';
import PasskeyItem from '@/components/PasskeyItem.vue';
import PasskeyRegister from '@/components/PasskeyRegister.vue';
import type { Passkey } from '@/types/auth';

export type Props = {
    /** Whether Fortify's passkeys feature is on; without it the section isn't shown. */
    canManagePasskeys?: boolean;
    /** The user's passkeys. */
    passkeys?: Passkey[];
};

withDefaults(defineProps<Props>(), {
    canManagePasskeys: false,
    passkeys: () => [],
});

/**
 * Delete a passkey. `onError` is the row's own callback, so it stops showing that it is being deleted when
 * deleting fails.
 */
const handleDelete = (id: number, onError: () => void) => {
    router.delete(destroy.url(id), {
        preserveScroll: true,
        onError,
    });
};

/** Reload the page after a passkey was added, so the list shows it. */
const handleRegisterSuccess = () => {
    router.reload();
};
</script>

<template>
    <div v-if="canManagePasskeys">
        <Heading
            variant="small"
            :title="__('Passkeys')"
            :description="__('Manage your passkeys for passwordless sign-in')"
        />

        <q-card flat bordered class="q-mb-md">
            <q-list v-if="passkeys.length" separator>
                <PasskeyItem
                    v-for="passkey in passkeys"
                    :key="passkey.id"
                    :passkey="passkey"
                    @remove="handleDelete"
                />
            </q-list>

            <q-card-section v-else class="column items-center q-py-xl">
                <q-icon name="key" size="md" class="text-muted q-mb-sm" />
                <div class="text-weight-medium">
                    {{ __('No passkeys yet') }}
                </div>
                <div class="text-body2 text-muted">
                    {{ __('Add a passkey to sign in without a password') }}
                </div>
            </q-card-section>
        </q-card>

        <PasskeyRegister @success="handleRegisterSuccess" />
    </div>
</template>
