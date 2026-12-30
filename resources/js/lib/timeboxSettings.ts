/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

import { computed } from 'vue';
import type { ComputedRef, WritableComputedRef } from 'vue';
import type { TimeboxSettings } from '@/types';

/** The fields of the timebox settings (spec 5.7), in the order the form shows them. */
export const timeboxSettingKeys: (keyof TimeboxSettings)[] = [
    'new_item_minutes',
    'calendar_interval_minutes',
    'calendar_days',
    'work_day_starts_at',
    'work_day_ends_at',
    'workdays',
    'timezone',
    'use_available_time',
    'reserve_log_time',
    'log_time_minutes',
];

export type TimeboxSettingsErrors = Partial<
    Record<keyof TimeboxSettings | `workdays.${number}`, string>
>;

/** A form that holds the timebox settings, each field name prefixed. */
type SettingsForm = object & {
    errors: Partial<Record<string, string>>;
};

/**
 * The timebox settings held in a form, as one object for TimeboxSettingsFields: reading picks the fields,
 * writing puts them back.
 *
 * @param form - An Inertia form with the settings among its fields.
 * @param prefix - What the settings' field names start with in the form, such as "default_"; none by default.
 * @returns The settings, and their validation errors under the names without the prefix.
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
