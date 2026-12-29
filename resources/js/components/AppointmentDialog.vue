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
import { Notify } from 'quasar';
import { computed, ref } from 'vue';
import { formatTimeRange, reloadAppointments } from '@/lib/calendar';
import { __, dateLocale } from '@/lib/i18n';
import { destroy } from '@/routes/appointments';
import type { Appointment } from '@/types';

const props = defineProps<{
    /** The appointment to show; the dialog shows nothing without one. */
    appointment: Appointment | null;
}>();

/** Whether the dialog is open (v-model). */
const isOpen = defineModel<boolean>({ required: true });

const isConfirmOpen = ref(false);
const isDeleting = ref(false);

/** All-day appointments show their day; others their day and times. */
const when = computed(() => {
    const appointment = props.appointment;

    if (!appointment) {
        return '';
    }

    if (!appointment.allDay) {
        return formatTimeRange(appointment.start, appointment.end);
    }

    return new Date(`${appointment.start}T00:00:00Z`).toLocaleDateString(
        dateLocale(),
        { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' },
    );
});

const isDecline = computed(() => props.appointment?.deleteAction === 'decline');

/** What deleting does, told before the user confirms. */
const confirmText = computed(() => {
    const title = props.appointment?.title ?? '';

    if (isDecline.value) {
        return __(
            'Decline ":title"? It leaves your Outlook calendar and the organiser is told you declined.',
            { title },
        );
    }

    return props.appointment?.isMeeting
        ? __(
              'Delete ":title" from Outlook? The attendees get a cancellation.',
              { title },
          )
        : __('Delete ":title" from Outlook?', { title });
});

/**
 * Delete the appointment from Outlook, or decline it when someone else organised it (the server decides from
 * Outlook, not from this page), and close the dialog. A refusal, for instance because the appointment changed
 * in Outlook since the page showed it, is shown in a toast and the appointments reload.
 */
function deleteAppointment(): void {
    if (!props.appointment) {
        return;
    }

    isDeleting.value = true;
    router.visit(destroy(), {
        data: {
            id: props.appointment.id,
            last_modified: props.appointment.lastModified,
        },
        only: ['appointments'],
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isConfirmOpen.value = false;
            isOpen.value = false;
        },
        onError: (errors) => {
            isConfirmOpen.value = false;
            Notify.create({
                type: 'negative',
                message:
                    errors.id ?? __('The appointment could not be deleted.'),
            });
            reloadAppointments();
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
}
</script>

<template>
    <!-- Full screen on a phone; a card of its own width on larger screens. -->
    <q-dialog
        v-model="isOpen"
        :maximized="$q.screen.xs"
        data-test="appointment-dialog"
    >
        <q-card
            v-if="appointment"
            :style="$q.screen.xs ? undefined : 'width: 480px; max-width: 92vw'"
        >
            <q-card-section class="row items-start no-wrap q-gutter-x-md">
                <q-icon
                    name="event"
                    size="md"
                    class="timebox-appointment-icon q-mt-xs"
                />
                <div class="col">
                    <div class="text-overline text-muted">
                        {{ __('Outlook appointment') }}
                    </div>
                    <div class="text-h6" data-test="appointment-title">
                        {{ appointment.title || __('(No title)') }}
                    </div>
                    <div class="text-body2 text-muted">{{ when }}</div>
                </div>
            </q-card-section>

            <q-card-section class="q-pt-none">
                <q-list dense>
                    <q-item v-if="appointment.location" class="q-px-none">
                        <q-item-section avatar>
                            <q-icon name="place" size="xs" />
                        </q-item-section>
                        <q-item-section>{{
                            appointment.location
                        }}</q-item-section>
                    </q-item>
                    <q-item
                        v-if="!appointment.isOrganizer && appointment.organizer"
                        class="q-px-none"
                    >
                        <q-item-section avatar>
                            <q-icon name="person" size="xs" />
                        </q-item-section>
                        <q-item-section>{{
                            __('Organised by :name', {
                                name: appointment.organizer,
                            })
                        }}</q-item-section>
                    </q-item>
                </q-list>
                <div class="text-caption text-muted q-mt-sm">
                    {{
                        appointment.canMove
                            ? __(
                                  'Drag the appointment in the calendar to move it in Outlook.',
                              )
                            : appointment.allDay
                              ? __(
                                    'All-day appointments can only be changed in Outlook.',
                                )
                              : __('Only the organiser can move this meeting.')
                    }}
                </div>
            </q-card-section>

            <q-card-actions class="q-px-md q-pb-md">
                <q-btn
                    flat
                    no-caps
                    color="negative"
                    :icon="isDecline ? 'event_busy' : 'delete'"
                    :label="isDecline ? __('Decline') : __('Delete')"
                    data-test="appointment-delete"
                    @click="isConfirmOpen = true"
                />
                <q-space />
                <q-btn
                    v-if="appointment.webLink"
                    flat
                    no-caps
                    color="primary"
                    icon="open_in_new"
                    :label="__('Open in Outlook')"
                    :href="appointment.webLink"
                    target="_blank"
                    rel="noopener"
                />
                <q-btn v-close-popup flat no-caps :label="__('Close')" />
            </q-card-actions>
        </q-card>

        <q-dialog v-model="isConfirmOpen">
            <q-card style="width: 420px; max-width: 90vw">
                <q-card-section>
                    <div class="text-h6">
                        {{
                            isDecline
                                ? __('Decline meeting')
                                : __('Delete appointment')
                        }}
                    </div>
                    <p class="text-body2 text-muted q-mt-sm q-mb-none">
                        {{ confirmText }}
                    </p>
                </q-card-section>
                <q-card-actions align="right">
                    <q-btn v-close-popup flat no-caps :label="__('Cancel')" />
                    <q-btn
                        unelevated
                        no-caps
                        color="negative"
                        :label="isDecline ? __('Decline') : __('Delete')"
                        data-test="appointment-confirm-delete"
                        :loading="isDeleting"
                        @click="deleteAppointment"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </q-dialog>
</template>

<style scoped lang="scss">
.timebox-appointment-icon {
    color: $blue-grey-5;
}
</style>
