<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import OrganisationMembership from '@/components/OrganisationMembership.vue';
import { translatable } from '@/lib/i18n';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Profile settings'),
                href: edit(),
            },
        ],
    },
});

defineProps<{
    /** The user's organisation, if they belong to one. */
    organisation: { name: string; isAdmin: boolean; canLeave: boolean } | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

type PersonalDetail =
    | 'roepnaam'
    | 'tussenvoegsel'
    | 'naam'
    | 'adres'
    | 'postcode'
    | 'woonplaats'
    | 'land'
    | 'mobiel'
    | 'telefoon';

/**
 * The personal details from requirement 5.2, in form order. The labels are
 * English keys; the maximum lengths match ProfileValidationRules.
 */
const personalDetails: {
    field: PersonalDetail;
    label: string;
    maxlength: number;
    columns: string;
    autocomplete: string;
    type?: 'tel';
}[] = [
    {
        field: 'roepnaam',
        label: translatable('First name'),
        maxlength: 40,
        columns: 'col-sm-4',
        autocomplete: 'given-name',
    },
    {
        field: 'tussenvoegsel',
        label: translatable('Infix'),
        maxlength: 25,
        columns: 'col-sm-3',
        autocomplete: 'additional-name',
    },
    {
        field: 'naam',
        label: translatable('Surname'),
        maxlength: 225,
        columns: 'col-sm-5',
        autocomplete: 'family-name',
    },
    {
        field: 'adres',
        label: translatable('Address'),
        maxlength: 255,
        columns: 'col-sm-12',
        autocomplete: 'street-address',
    },
    {
        field: 'postcode',
        label: translatable('Postcode'),
        maxlength: 7,
        columns: 'col-sm-4',
        autocomplete: 'postal-code',
    },
    {
        field: 'woonplaats',
        label: translatable('City'),
        maxlength: 255,
        columns: 'col-sm-8',
        autocomplete: 'address-level2',
    },
    {
        field: 'land',
        label: translatable('Country'),
        maxlength: 255,
        columns: 'col-sm-12',
        autocomplete: 'country-name',
    },
    {
        field: 'mobiel',
        label: translatable('Mobile'),
        maxlength: 15,
        columns: 'col-sm-6',
        autocomplete: 'tel',
        type: 'tel',
    },
    {
        field: 'telefoon',
        label: translatable('Phone'),
        maxlength: 15,
        columns: 'col-sm-6',
        autocomplete: 'tel',
        type: 'tel',
    },
];

const form = useForm({
    name: user.value.name,
    email: user.value.email,
    ...(Object.fromEntries(
        personalDetails.map(({ field }) => [field, user.value[field] ?? null]),
    ) as Record<PersonalDetail, string | null>),
});

function submit(): void {
    form.submit(ProfileController.update(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="__('Profile settings')" />

    <h1 class="sr-only">{{ __('Profile settings') }}</h1>

    <div>
        <Heading
            variant="small"
            :title="__('Profile')"
            :description="
                __('Update your name, email address and personal details')
            "
        />

        <q-form class="q-gutter-y-md" @submit="submit">
            <q-input
                v-model="form.name"
                outlined
                :label="__('Name')"
                :placeholder="__('Full name')"
                autocomplete="name"
                :error="!!form.errors.name"
                :error-message="form.errors.name"
            />

            <q-input
                v-model="form.email"
                outlined
                type="email"
                :label="__('Email address')"
                :placeholder="__('Email address')"
                autocomplete="username"
                :error="!!form.errors.email"
                :error-message="form.errors.email"
            />

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="text-body2 text-muted q-mb-none">
                    {{ __('Your email address is unverified.') }}
                    <Link :href="send()" as="button" class="text-link">
                        {{
                            __('Click here to re-send the verification email.')
                        }}
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="text-body2 text-positive q-mt-sm"
                >
                    {{
                        __(
                            'A new verification link has been sent to your email address.',
                        )
                    }}
                </div>
            </div>

            <div>
                <div class="text-subtitle1">{{ __('Personal details') }}</div>
                <div class="text-body2 text-muted">
                    {{ __('Optional, used for your membership and invoices') }}
                </div>
            </div>

            <div class="row q-col-gutter-md">
                <div
                    v-for="detail in personalDetails"
                    :key="detail.field"
                    :class="['col-12', detail.columns]"
                >
                    <q-input
                        v-model="form[detail.field]"
                        outlined
                        clearable
                        :type="detail.type ?? 'text'"
                        :label="__(detail.label)"
                        :maxlength="detail.maxlength"
                        :autocomplete="detail.autocomplete"
                        :error="!!form.errors[detail.field]"
                        :error-message="form.errors[detail.field]"
                        :data-test="`profile-${detail.field}`"
                    />
                </div>
            </div>

            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                :label="__('Save')"
                :loading="form.processing"
                data-test="update-profile-button"
            />
        </q-form>
    </div>

    <OrganisationMembership v-if="organisation" :organisation="organisation" />

    <DeleteUser />
</template>
