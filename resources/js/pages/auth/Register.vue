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
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { translatable } from '@/lib/i18n';
import { membershipModels } from '@/lib/membership';
import type { MembershipType } from '@/lib/membership';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    /**
     * The password rules in the HTML `passwordrules` format, so password managers suggest a password the server takes.
     */
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: translatable('Create an account'),
        description: translatable(
            'Choose a membership and enter your details below',
        ),
    },
});

const form = useForm({
    membership_type: 'personal' as MembershipType,
    group_name: '',
    organisation_name: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

/** Create the account with its membership; the server then sends the user to the payment page. */
function submit(): void {
    form.submit(store(), {
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="__('Register')" />

    <q-form class="q-gutter-y-md" @submit="submit">
        <div>
            <div id="membership-label" class="text-subtitle2 q-mb-sm">
                {{ __('Membership') }}
            </div>
            <q-list
                role="radiogroup"
                aria-labelledby="membership-label"
                class="column q-gutter-y-sm"
            >
                <q-item
                    v-for="model in membershipModels"
                    :key="model.value"
                    tag="label"
                    class="membership-option rounded-borders"
                    :class="{
                        'membership-option--selected':
                            form.membership_type === model.value,
                    }"
                    :active="form.membership_type === model.value"
                    :data-test="`membership-${model.value}`"
                >
                    <q-item-section avatar>
                        <q-radio
                            v-model="form.membership_type"
                            :val="model.value"
                            color="primary"
                            :tabindex="1"
                        />
                    </q-item-section>
                    <q-item-section>
                        <q-item-label>{{ __(model.label) }}</q-item-label>
                        <q-item-label caption>
                            {{ __(model.description) }}
                        </q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <q-icon :name="model.icon" size="sm" />
                    </q-item-section>
                </q-item>
            </q-list>
            <div
                v-if="form.errors.membership_type"
                class="text-negative text-caption q-mt-xs"
            >
                {{ form.errors.membership_type }}
            </div>
        </div>

        <q-input
            v-if="form.membership_type === 'group'"
            v-model="form.group_name"
            outlined
            :label="__('Group name')"
            maxlength="80"
            :tabindex="2"
            :error="!!form.errors.group_name"
            :error-message="form.errors.group_name"
        />

        <q-input
            v-if="form.membership_type === 'organisation'"
            v-model="form.organisation_name"
            outlined
            :label="__('Organisation name')"
            autocomplete="organization"
            :tabindex="2"
            :error="!!form.errors.organisation_name"
            :error-message="form.errors.organisation_name"
        />

        <q-input
            v-model="form.name"
            outlined
            :label="__('Name')"
            :placeholder="__('Full name')"
            autocomplete="name"
            autofocus
            :tabindex="3"
            :error="!!form.errors.name"
            :error-message="form.errors.name"
        />

        <q-input
            v-model="form.email"
            outlined
            type="email"
            :label="__('Email address')"
            placeholder="email@example.com"
            autocomplete="email"
            :tabindex="4"
            :error="!!form.errors.email"
            :error-message="form.errors.email"
        />

        <PasswordInput
            v-model="form.password"
            :label="__('Password')"
            autocomplete="new-password"
            :passwordrules="passwordRules"
            :tabindex="5"
            :error="!!form.errors.password"
            :error-message="form.errors.password"
        />

        <PasswordInput
            v-model="form.password_confirmation"
            :label="__('Confirm password')"
            autocomplete="new-password"
            :passwordrules="passwordRules"
            :tabindex="6"
            :error="!!form.errors.password_confirmation"
            :error-message="form.errors.password_confirmation"
        />

        <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            class="full-width"
            :label="__('Create account')"
            :tabindex="7"
            :loading="form.processing"
            data-test="register-user-button"
        />

        <div class="text-center text-body2 text-muted">
            {{ __('Already have an account?') }}
            <TextLink :href="login()" :tabindex="8">{{
                __('Log in')
            }}</TextLink>
        </div>
    </q-form>
</template>

<style scoped lang="scss">
.membership-option {
    border: 1px solid rgba(128, 128, 128, 0.35);
}

.membership-option--selected {
    border-color: currentColor;
}
</style>
