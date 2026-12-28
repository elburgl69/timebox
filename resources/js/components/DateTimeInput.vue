<script setup lang="ts">
import { __ } from '@/lib/i18n';

/**
 * A date and time typed as "YYYY-MM-DD HH:MM", or picked with Quasar's date and time pickers. Other attributes
 * (label, clearable, error, error-message, data-test) go to the q-input.
 */
const value = defineModel<string | null>({ required: true });
</script>

<template>
    <q-input
        v-model="value"
        outlined
        mask="####-##-## ##:##"
        :hint="__('YYYY-MM-DD HH:MM')"
    >
        <template #append>
            <q-icon
                name="event"
                class="cursor-pointer"
                :aria-label="__('Pick a date')"
            >
                <q-popup-proxy
                    cover
                    transition-show="scale"
                    transition-hide="scale"
                >
                    <q-date
                        v-model="value"
                        mask="YYYY-MM-DD HH:mm"
                        :first-day-of-week="1"
                    >
                        <div class="row items-center justify-end">
                            <q-btn
                                v-close-popup
                                flat
                                no-caps
                                color="primary"
                                :label="__('Close')"
                            />
                        </div>
                    </q-date>
                </q-popup-proxy>
            </q-icon>
            <q-icon
                name="access_time"
                class="cursor-pointer q-ml-xs"
                :aria-label="__('Pick a time')"
            >
                <q-popup-proxy
                    cover
                    transition-show="scale"
                    transition-hide="scale"
                >
                    <q-time v-model="value" mask="YYYY-MM-DD HH:mm" format24h>
                        <div class="row items-center justify-end">
                            <q-btn
                                v-close-popup
                                flat
                                no-caps
                                color="primary"
                                :label="__('Close')"
                            />
                        </div>
                    </q-time>
                </q-popup-proxy>
            </q-icon>
        </template>
    </q-input>
</template>
