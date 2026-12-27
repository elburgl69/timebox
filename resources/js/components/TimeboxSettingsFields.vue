<script setup lang="ts">
import { computed, ref } from 'vue';
import { __ } from '@/lib/i18n';
import type { TimeboxSettingsErrors } from '@/lib/timeboxSettings';
import type { TimeboxSettings } from '@/types';

const settings = defineModel<TimeboxSettings>({ required: true });

const props = defineProps<{
    errors: TimeboxSettingsErrors;
    /** The time zones that can be chosen (PHP's list, which the server validates against). */
    timezones: string[];
    /** Prefix for the data-test attributes, so a page can hold more than one set. */
    testPrefix?: string;
}>();

const intervalOptions = computed(() =>
    [5, 10, 15, 20, 30, 60].map((minutes) => ({
        label: formatDuration(minutes),
        value: minutes,
    })),
);

const itemLengthOptions = computed(() =>
    [5, 10, ...Array.from({ length: 16 }, (_, index) => (index + 1) * 15)].map(
        (minutes) => ({ label: formatDuration(minutes), value: minutes }),
    ),
);

/** ISO weekdays, Monday first. */
const weekdayOptions = computed(() =>
    [
        __('Monday'),
        __('Tuesday'),
        __('Wednesday'),
        __('Thursday'),
        __('Friday'),
        __('Saturday'),
        __('Sunday'),
    ].map((label, index) => ({ label, value: index + 1 })),
);

const workdaysError = computed(
    () =>
        props.errors.workdays ??
        Object.entries(props.errors).find(([field]) =>
            field.startsWith('workdays.'),
        )?.[1],
);

function formatDuration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    const minutesLabel = __(':count minutes', { count: rest });

    if (hours === 0) {
        return minutesLabel;
    }

    const hoursLabel =
        hours === 1 ? __('1 hour') : __(':count hours', { count: hours });

    return rest === 0 ? hoursLabel : `${hoursLabel} ${minutesLabel}`;
}

function update<Key extends keyof TimeboxSettings>(
    key: Key,
    value: TimeboxSettings[Key],
): void {
    settings.value = { ...settings.value, [key]: value };
}

/** The time zones matching what is typed in the time zone field. */
const filteredTimezones = ref<string[]>([]);

function filterTimezones(
    search: string,
    done: (callback: () => void) => void,
): void {
    const needle = search.toLowerCase().replaceAll(' ', '_');

    done(() => {
        filteredTimezones.value = props.timezones.filter((timezone) =>
            timezone.toLowerCase().includes(needle),
        );
    });
}

function testId(name: string): string {
    return `${props.testPrefix ?? 'timebox'}-${name}`;
}
</script>

<template>
    <div class="q-gutter-y-md">
        <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
                <q-select
                    :model-value="settings.calendar_interval_minutes"
                    outlined
                    emit-value
                    map-options
                    :label="__('Calendar interval')"
                    :hint="__('The height of one row in the calendar')"
                    :options="intervalOptions"
                    :error="!!errors.calendar_interval_minutes"
                    :error-message="errors.calendar_interval_minutes"
                    :data-test="testId('interval')"
                    @update:model-value="
                        (value: number) =>
                            update('calendar_interval_minutes', value)
                    "
                />
            </div>
            <div class="col-12 col-sm-6">
                <q-select
                    :model-value="settings.new_item_minutes"
                    outlined
                    emit-value
                    map-options
                    :label="__('Maximum time box length')"
                    :hint="
                        __(
                            'A focus item dragged into the calendar gets this length, or ends earlier where the next time box or appointment starts',
                        )
                    "
                    :options="itemLengthOptions"
                    :error="!!errors.new_item_minutes"
                    :error-message="errors.new_item_minutes"
                    :data-test="testId('item-length')"
                    @update:model-value="
                        (value: number) => update('new_item_minutes', value)
                    "
                />
            </div>
        </div>

        <q-item tag="label" class="q-px-none">
            <q-item-section>
                <q-item-label>{{ __('Use available time') }}</q-item-label>
                <q-item-label caption>
                    {{
                        __(
                            'A focus item dragged into the calendar also ends no later than the end of the work day',
                        )
                    }}
                </q-item-label>
            </q-item-section>
            <q-item-section side>
                <q-toggle
                    :model-value="settings.use_available_time"
                    color="primary"
                    :data-test="testId('use-available-time')"
                    @update:model-value="
                        (value: boolean) => update('use_available_time', value)
                    "
                />
            </q-item-section>
        </q-item>
        <div
            v-if="errors.use_available_time"
            class="text-caption text-negative"
        >
            {{ errors.use_available_time }}
        </div>

        <div>
            <div class="text-body2">
                {{
                    __('Days shown: :count', { count: settings.calendar_days })
                }}
            </div>
            <q-slider
                :model-value="settings.calendar_days"
                :min="1"
                :max="7"
                markers
                marker-labels
                snap
                color="primary"
                :data-test="testId('days')"
                @update:model-value="
                    (value: number | null) =>
                        update('calendar_days', value ?? 1)
                "
            />
            <div v-if="errors.calendar_days" class="text-caption text-negative">
                {{ errors.calendar_days }}
            </div>
        </div>

        <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
                <q-input
                    :model-value="settings.work_day_starts_at"
                    outlined
                    type="time"
                    :label="__('Work day starts at')"
                    :error="!!errors.work_day_starts_at"
                    :error-message="errors.work_day_starts_at"
                    :data-test="testId('starts-at')"
                    @update:model-value="
                        (value: string | number | null) =>
                            update('work_day_starts_at', String(value ?? ''))
                    "
                />
            </div>
            <div class="col-12 col-sm-6">
                <q-input
                    :model-value="settings.work_day_ends_at"
                    outlined
                    type="time"
                    :label="__('Work day ends at')"
                    :error="!!errors.work_day_ends_at"
                    :error-message="errors.work_day_ends_at"
                    :data-test="testId('ends-at')"
                    @update:model-value="
                        (value: string | number | null) =>
                            update('work_day_ends_at', String(value ?? ''))
                    "
                />
            </div>
        </div>

        <div>
            <div class="text-body2">{{ __('Work days') }}</div>
            <q-option-group
                :model-value="settings.workdays"
                type="checkbox"
                inline
                color="primary"
                :options="weekdayOptions"
                :data-test="testId('workdays')"
                @update:model-value="
                    (value: number[]) =>
                        update(
                            'workdays',
                            [...value].sort((a, b) => a - b),
                        )
                "
            />
            <div class="text-caption text-muted">
                {{
                    __(
                        'The calendar shows every day; days that are not work days are greyed out.',
                    )
                }}
            </div>
            <div v-if="workdaysError" class="text-caption text-negative">
                {{ workdaysError }}
            </div>
        </div>

        <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
                <q-select
                    :model-value="settings.timezone"
                    outlined
                    use-input
                    fill-input
                    hide-selected
                    input-debounce="0"
                    :label="__('Time zone')"
                    :hint="
                        __('Outlook appointments are shown in this time zone')
                    "
                    :options="filteredTimezones"
                    :error="!!errors.timezone"
                    :error-message="errors.timezone"
                    :data-test="testId('timezone')"
                    @filter="filterTimezones"
                    @update:model-value="
                        (value: string) => update('timezone', value)
                    "
                />
            </div>
        </div>
    </div>
</template>
