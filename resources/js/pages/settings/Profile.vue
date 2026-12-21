<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const form = useForm({
    name: user.value.name,
    email: user.value.email,
});

function submit(): void {
    form.submit(ProfileController.update(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div>
        <Heading
            variant="small"
            title="Profile"
            description="Update your name and email address"
        />

        <q-form class="q-gutter-y-md" @submit="submit">
            <q-input
                v-model="form.name"
                outlined
                label="Name"
                placeholder="Full name"
                autocomplete="name"
                :error="!!form.errors.name"
                :error-message="form.errors.name"
            />

            <q-input
                v-model="form.email"
                outlined
                type="email"
                label="Email address"
                placeholder="Email address"
                autocomplete="username"
                :error="!!form.errors.email"
                :error-message="form.errors.email"
            />

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="text-body2 text-muted q-mb-none">
                    Your email address is unverified.
                    <Link :href="send()" as="button" class="text-link">
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="text-body2 text-positive q-mt-sm"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                label="Save"
                :loading="form.processing"
                data-test="update-profile-button"
            />
        </q-form>
    </div>

    <DeleteUser />
</template>
