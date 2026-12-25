<?php

namespace App\Concerns;

use DateTimeZone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Validation for the timebox settings (requirement 5.7): a user's own, and the application's defaults for new users.
 */
trait TimeboxSettingsValidationRules
{
    /**
     * The calendar intervals that can be chosen, in minutes.
     *
     * @var list<int>
     */
    public const array CALENDAR_INTERVALS = [5, 10, 15, 20, 30, 60];

    /**
     * Get the validation rules for the timebox settings, with each field name prefixed.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function timeboxSettingsRules(string $prefix = ''): array
    {
        return [
            $prefix.'new_item_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            $prefix.'calendar_interval_minutes' => ['required', 'integer', Rule::in(self::CALENDAR_INTERVALS)],
            $prefix.'calendar_days' => ['required', 'integer', 'min:1', 'max:7'],
            $prefix.'work_day_starts_at' => ['required', 'date_format:H:i'],
            $prefix.'work_day_ends_at' => ['required', 'date_format:H:i', 'after:'.$prefix.'work_day_starts_at'],
            $prefix.'workdays' => ['required', 'array', 'min:1'],
            $prefix.'workdays.*' => ['integer', 'distinct', 'between:1,7'],
            $prefix.'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            $prefix.'use_available_time' => ['required', 'boolean'],
        ];
    }

    /**
     * Get the custom validation messages for the timebox settings, with each field name prefixed.
     *
     * @return array<string, string>
     */
    protected function timeboxSettingsMessages(string $prefix = ''): array
    {
        return [
            $prefix.'work_day_ends_at.after' => __('The work day must end after it starts.'),
        ];
    }

    /**
     * The validated timebox settings, with the work days as sorted ISO weekday numbers.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function normalizeTimeboxSettings(array $validated, string $prefix = ''): array
    {
        /** @var array<int, int|string> $workdays */
        $workdays = $validated[$prefix.'workdays'];
        $workdays = array_map(intval(...), $workdays);
        sort($workdays);

        return [...$validated, $prefix.'workdays' => $workdays];
    }
}
