import { computed } from 'vue';
import type { ComputedRef, WritableComputedRef } from 'vue';
import type { TimeboxSettings } from '@/types';

export const timeboxSettingKeys: (keyof TimeboxSettings)[] = [
    'new_item_minutes',
    'calendar_interval_minutes',
    'calendar_days',
    'work_day_starts_at',
    'work_day_ends_at',
    'workdays',
    'timezone',
    'use_available_time',
];

export type TimeboxSettingsErrors = Partial<
    Record<keyof TimeboxSettings | `workdays.${number}`, string>
>;

/** A form that holds the timebox settings, each field name prefixed. */
type SettingsForm = object & {
    errors: Partial<Record<string, string>>;
};

/**
 * The timebox settings held in a form under the given prefix, as one object for
 * TimeboxSettingsFields: reading picks the fields, writing puts them back.
 */
export function useTimeboxSettings(
    form: SettingsForm,
    prefix = '',
): {
    settings: WritableComputedRef<TimeboxSettings>;
    errors: ComputedRef<TimeboxSettingsErrors>;
} {
    const fields = form as Record<string, unknown>;

    const settings = computed<TimeboxSettings>({
        get: () =>
            Object.fromEntries(
                timeboxSettingKeys.map((key) => [key, fields[prefix + key]]),
            ) as TimeboxSettings,
        set: (value) => {
            for (const key of timeboxSettingKeys) {
                fields[prefix + key] = value[key];
            }
        },
    });

    const errors = computed<TimeboxSettingsErrors>(() =>
        Object.fromEntries(
            Object.entries(form.errors)
                .filter(([field]) => field.startsWith(prefix))
                .map(([field, message]) => [
                    field.slice(prefix.length),
                    message,
                ]),
        ),
    );

    return { settings, errors };
}
