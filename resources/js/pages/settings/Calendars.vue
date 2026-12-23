<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { useQuasar } from 'quasar';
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

defineProps<{
    microsoft: {
        /** Whether the Microsoft app is set up on this server. */
        configured: boolean;
        connection: {
            accountEmail: string | null;
            accountName: string | null;
            needsReconnect: boolean;
        } | null;
    };
}>();

const $q = useQuasar();
const isDisconnecting = ref(false);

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
