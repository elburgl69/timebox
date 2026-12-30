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
import { useForm } from '@inertiajs/vue3';
import { computed, ref, useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import PasswordInput from '@/components/PasswordInput.vue';

const isOpen = ref(false);
const passwordInput = useTemplateRef('passwordInput');

const form = useForm({
    password: '',
});

/**
 * Why the account can't be deleted yet, such as being the last administrator of a group; the server sends it
 * under `account`, which isn't a field of the form.
 */
const accountError = computed(
    () => (form.errors as Partial<Record<string, string>>).account,
);

/**
 * Delete the account, after the server has checked the password typed. A wrong password puts the cursor back
 * in the password field.
 */
function submit(): void {
    form.submit(ProfileController.destroy(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => passwordInput.value?.focus(),
    });
}

/** Close the dialog and clear the password and its error. */
function cancel(): void {
    form.clearErrors();
    form.reset();
    isOpen.value = false;
}
</script>

<template>
    <div>
        <Heading
            variant="small"
            :title="__('Delete account')"
            :description="__('Delete your account and all of its resources')"
        />

        <q-banner rounded class="bg-red-1 text-negative">
            <div class="text-weight-medium">{{ __('Warning') }}</div>
            <div class="text-body2">
                {{ __('Please proceed with caution, this cannot be undone.') }}
            </div>
            <template #action>
                <q-btn
                    unelevated
                    color="negative"
                    :label="__('Delete account')"
                    no-caps
                    data-test="delete-user-button"
                    @click="isOpen = true"
                />
            </template>
        </q-banner>

        <q-dialog v-model="isOpen" @hide="cancel">
            <q-card style="width: 480px; max-width: 90vw">
                <q-form @submit="submit">
                    <q-card-section>
                        <div class="text-h6">
                            {{
                                __(
                                    'Are you sure you want to delete your account?',
                                )
                            }}
                        </div>
                        <p class="text-body2 text-muted q-mt-sm q-mb-none">
                            {{
                                __(
                                    'Once your account is deleted, all of its resources and data will also be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.',
                                )
                            }}
                        </p>
                    </q-card-section>

                    <q-card-section>
                        <PasswordInput
                            ref="passwordInput"
                            v-model="form.password"
                            :label="__('Password')"
                            autocomplete="current-password"
                            :error="!!form.errors.password"
                            :error-message="form.errors.password"
                        />
                        <div
                            v-if="accountError"
                            class="text-body2 text-negative q-mt-sm"
                            role="alert"
                            data-test="delete-user-account-error"
                        >
                            {{ accountError }}
                        </div>
                    </q-card-section>

                    <q-card-actions align="right">
                        <q-btn
                            flat
                            no-caps
                            :label="__('Cancel')"
                            @click="cancel"
                        />
                        <q-btn
                            type="submit"
                            unelevated
                            no-caps
                            color="negative"
                            :label="__('Delete account')"
                            :loading="form.processing"
                            data-test="confirm-delete-user-button"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </q-dialog>
    </div>
</template>
