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
import { Head, router } from '@inertiajs/vue3';
import { copyToClipboard, Notify, useQuasar } from 'quasar';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { __, translatable } from '@/lib/i18n';
import { toUrl } from '@/lib/utils';
import { destroy, edit, redirect } from '@/routes/calendar-connections';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: translatable('Connected calendars'),
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    /**
     * Outlook: whether this server has the Microsoft app set up, the user's connected account, and the admin consent
     * link when their organisation has to allow Timebox first.
     */
    microsoft: {
        /** Whether the Microsoft app is set up on this server. */
        configured: boolean;
        /** The user's connected Microsoft account; null when they haven't connected one. */
        connection: {
            accountEmail: string | null;
            accountName: string | null;
            /** Microsoft refused to refresh the access token, so the user has to connect again. */
            needsReconnect: boolean;
        } | null;
        /** Set after Microsoft said the user's organisation has to allow Timebox first. */
        adminConsentUrl: string | null;
    };
}>();

const $q = useQuasar();
const isDisconnecting = ref(false);

/**
 * Copy the admin consent link (for the user's IT administrator) to the clipboard, and say whether that worked.
 */
async function copyAdminConsentUrl(): Promise<void> {
    try {
        await copyToClipboard(props.microsoft.adminConsentUrl ?? '');
        Notify.create({ type: 'positive', message: __('Link copied.') });
    } catch {
        Notify.create({
            type: 'negative',
            message: __(
                'The link could not be copied. Select it and copy it yourself.',
            ),
        });
    }
}

/**
 * Ask before disconnecting the Microsoft account, then disconnect it. Nothing changes in Outlook.
 */
function disconnect(): void {
    $q.dialog({
        title: __('Disconnect Outlook'),
        message: __(
            'Your Outlook appointments will no longer be shown in the calendar. Nothing changes in Outlook.',
        ),
        cancel: { flat: true, noCaps: true, label: __('Cancel') },
        ok: {
            unelevated: true,
            noCaps: true,
            color: 'negative',
            label: __('Disconnect'),
        },
        persistent: true,
    }).onOk(() => {
        isDisconnecting.value = true;
        router.visit(destroy(), {
            preserveScroll: true,
            onFinish: () => {
                isDisconnecting.value = false;
            },
        });
    });
}
</script>

<template>
    <Head :title="__('Connected calendars')" />

    <h1 class="sr-only">{{ __('Connected calendars') }}</h1>

    <div>
        <Heading
            variant="small"
            :title="__('Outlook')"
            :description="
                __(
                    'Show the appointments from your Outlook calendar (Microsoft 365, Outlook.com or Hotmail) next to your time boxes.',
                )
            "
        />

        <q-banner
            v-if="!microsoft.configured"
            rounded
            class="bg-grey-2 text-body2"
            data-test="microsoft-not-configured"
        >
            {{
                __(
                    'Connecting Outlook is not set up on this server yet. Ask your administrator.',
                )
            }}
        </q-banner>

        <template v-else-if="microsoft.connection">
            <q-banner
                v-if="microsoft.connection.needsReconnect"
                rounded
                class="bg-orange-1 text-body2 q-mb-md"
                data-test="microsoft-needs-reconnect"
            >
                <template #avatar>
                    <q-icon name="warning" color="warning" />
                </template>
                {{
                    __(
                        'Timebox can no longer reach your Outlook calendar. Connect it again.',
                    )
                }}
            </q-banner>

            <q-list bordered class="rounded-borders">
                <q-item data-test="microsoft-connection">
                    <q-item-section avatar>
                        <q-icon name="event" color="blue-grey" />
                    </q-item-section>
                    <q-item-section>
                        <q-item-label>{{
                            microsoft.connection.accountName ??
                            microsoft.connection.accountEmail
                        }}</q-item-label>
                        <q-item-label caption>{{
                            microsoft.connection.accountEmail
                        }}</q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <div class="row q-gutter-sm">
                            <q-btn
                                outline
                                no-caps
                                color="primary"
                                :label="__('Connect again')"
                                :href="toUrl(redirect())"
                                data-test="microsoft-reconnect"
                            />
                            <q-btn
                                flat
                                no-caps
                                color="negative"
                                :label="__('Disconnect')"
                                :loading="isDisconnecting"
                                data-test="microsoft-disconnect"
                                @click="disconnect"
                            />
                        </div>
                    </q-item-section>
                </q-item>
            </q-list>

            <p class="text-caption text-muted q-mt-md">
                {{
                    __(
                        "Disconnecting deletes Timebox's access here. You can also withdraw it in your Microsoft account, under privacy or apps.",
                    )
                }}
            </p>
        </template>

        <template v-else>
            <q-banner
                v-if="microsoft.adminConsentUrl"
                rounded
                :class="[
                    'text-body2 q-mb-md',
                    $q.dark.isActive ? 'bg-grey-9' : 'bg-orange-1',
                ]"
                data-test="microsoft-admin-consent"
            >
                <template #avatar>
                    <q-icon name="admin_panel_settings" color="warning" />
                </template>
                <div class="text-subtitle2 q-mb-xs">
                    {{ __('Your organisation has to allow Timebox first') }}
                </div>
                <p>
                    {{
                        __(
                            'Your organisation lets only its IT administrator allow apps like Timebox. Send them the link below: they sign in with their administrator account and allow Timebox once, for everyone in your organisation. Then connect your calendar again.',
                        )
                    }}
                </p>
                <q-input
                    :model-value="microsoft.adminConsentUrl"
                    type="textarea"
                    autogrow
                    readonly
                    outlined
                    dense
                    input-class="admin-consent-url"
                    :label="__('Link for your IT administrator')"
                    data-test="microsoft-admin-consent-url"
                >
                    <template #append>
                        <q-btn
                            flat
                            round
                            dense
                            icon="content_copy"
                            :aria-label="__('Copy link')"
                            data-test="microsoft-admin-consent-copy"
                            @click="copyAdminConsentUrl"
                        >
                            <q-tooltip>{{ __('Copy link') }}</q-tooltip>
                        </q-btn>
                    </template>
                </q-input>
                <p class="text-caption text-muted q-mt-sm q-mb-none">
                    {{
                        __(
                            'Want to use a personal Outlook.com or Hotmail account instead? Connect again and choose that account.',
                        )
                    }}
                </p>
            </q-banner>

            <p class="text-body2">
                {{
                    __(
                        'Microsoft will ask you to sign in and to allow Timebox to read and change your calendar. Appointments are not stored in Timebox: they are fetched from Outlook when you open the calendar.',
                    )
                }}
            </p>
            <!-- A full page visit: Microsoft's sign-in page is not an Inertia page. -->
            <q-btn
                unelevated
                no-caps
                color="primary"
                icon="event"
                :label="__('Connect Outlook calendar')"
                :href="toUrl(redirect())"
                data-test="microsoft-connect"
            />
        </template>
    </div>
</template>

<style scoped lang="scss">
/* A long link without spaces: break it anywhere so all of it shows. */
:deep(.admin-consent-url) {
    word-break: break-all;
}
</style>
