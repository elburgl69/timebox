<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import { toUrl, visitLink } from '@/lib/utils';
import { dashboard, login, register } from '@/routes';
</script>

<template>
    <Head :title="__('Welcome')" />

    <q-layout view="hHh lpr fff">
        <q-header
            class="bg-transparent"
            :class="$q.dark.isActive ? 'text-white' : 'text-dark'"
        >
            <q-toolbar class="q-pa-md">
                <q-space />
                <LocaleSwitcher class="q-mr-sm" />
                <q-btn
                    v-if="$page.props.auth.user"
                    outline
                    no-caps
                    :label="__('Dashboard')"
                    :href="toUrl(dashboard())"
                    @click="(event: Event) => visitLink(event, dashboard())"
                />
                <template v-else>
                    <q-btn
                        flat
                        no-caps
                        :label="__('Log in')"
                        :href="toUrl(login())"
                        @click="(event: Event) => visitLink(event, login())"
                    />
                    <q-btn
                        v-if="$page.props.canRegister"
                        outline
                        no-caps
                        class="q-ml-sm"
                        :label="__('Register')"
                        :href="toUrl(register())"
                        @click="(event: Event) => visitLink(event, register())"
                    />
                </template>
            </q-toolbar>
        </q-header>

        <q-page-container>
            <q-page class="flex flex-center q-pa-md">
                <div
                    class="column items-center text-center"
                    style="max-width: 480px"
                >
                    <AppLogo :show-name="false" size="64px" />
                    <h1 class="text-h4 q-mt-lg q-mb-sm">
                        {{ $page.props.name }}
                    </h1>
                    <p class="text-body1 text-muted">
                        {{
                            __(
                                'Plan your work in timeboxes, keep track of your focus items, and share them with your group or organisation.',
                            )
                        }}
                    </p>
                </div>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
