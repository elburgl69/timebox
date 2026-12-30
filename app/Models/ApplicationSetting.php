<?php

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

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The application-wide settings, kept in a single row and managed by administrators (beheerders):
 * mandatory two-factor authentication (requirement 1.3), whether new users can register, and the
 * timebox settings (requirement 5.7) that new users start with.
 *
 * @property int $id
 * @property bool $require_two_factor
 * @property bool $registration_open
 * @property int $invitation_valid_days How long an invitation link works
 * @property int|null $default_organisation_seat_limit The seat limit new organisations get; null is unlimited
 * @property int $default_new_item_minutes
 * @property int $default_calendar_interval_minutes
 * @property int $default_calendar_days
 * @property string $default_work_day_starts_at
 * @property string $default_work_day_ends_at
 * @property list<int> $default_workdays ISO weekday numbers, 1 (Monday) to 7 (Sunday)
 * @property string $default_timezone
 * @property bool $default_use_available_time
 * @property bool $default_reserve_log_time
 * @property int $default_log_time_minutes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'require_two_factor',
    'registration_open',
    'invitation_valid_days',
    'default_organisation_seat_limit',
    'default_new_item_minutes',
    'default_calendar_interval_minutes',
    'default_calendar_days',
    'default_work_day_starts_at',
    'default_work_day_ends_at',
    'default_workdays',
    'default_timezone',
    'default_use_available_time',
    'default_reserve_log_time',
    'default_log_time_minutes',
])]
class ApplicationSetting extends Model
{
    /** The prefix of the columns that hold the new users' timebox settings. */
    public const string DEFAULTS_PREFIX = 'default_';

    /**
     * The settings row, created with the defaults when there is none yet. Remembered for the request.
     */
    public static function current(): self
    {
        return once(fn (): self => self::query()->oldest('id')->first()
            ?? self::query()->create()->refresh());
    }

    /**
     * The timebox settings a new user starts with, as `user_settings` attributes.
     *
     * @return array{new_item_minutes: int, calendar_interval_minutes: int, calendar_days: int, work_day_starts_at: string, work_day_ends_at: string, workdays: list<int>, timezone: string, use_available_time: bool, reserve_log_time: bool, log_time_minutes: int}
     */
    public function newUserSettingDefaults(): array
    {
        return [
            'new_item_minutes' => $this->default_new_item_minutes,
            'calendar_interval_minutes' => $this->default_calendar_interval_minutes,
            'calendar_days' => $this->default_calendar_days,
            'work_day_starts_at' => $this->default_work_day_starts_at,
            'work_day_ends_at' => $this->default_work_day_ends_at,
            'workdays' => $this->default_workdays,
            'timezone' => $this->default_timezone,
            'use_available_time' => $this->default_use_available_time,
            'reserve_log_time' => $this->default_reserve_log_time,
            'log_time_minutes' => $this->default_log_time_minutes,
        ];
    }

    /**
     * The settings as the application settings page edits them.
     *
     * @return array<string, mixed>
     */
    public function toForm(): array
    {
        return [
            'require_two_factor' => $this->require_two_factor,
            'registration_open' => $this->registration_open,
            'invitation_valid_days' => $this->invitation_valid_days,
            'default_organisation_seat_limit' => $this->default_organisation_seat_limit,
            ...collect($this->newUserSettingDefaults())
                ->mapWithKeys(fn (mixed $value, string $key): array => [self::DEFAULTS_PREFIX.$key => $value])
                ->all(),
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'require_two_factor' => 'boolean',
            'registration_open' => 'boolean',
            'invitation_valid_days' => 'integer',
            'default_organisation_seat_limit' => 'integer',
            'default_new_item_minutes' => 'integer',
            'default_calendar_interval_minutes' => 'integer',
            'default_calendar_days' => 'integer',
            'default_workdays' => 'array',
            'default_use_available_time' => 'boolean',
            'default_reserve_log_time' => 'boolean',
            'default_log_time_minutes' => 'integer',
        ];
    }

    /**
     * The default start of the work day as "HH:MM".
     *
     * @return Attribute<string, string>
     */
    protected function defaultWorkDayStartsAt(): Attribute
    {
        return Attribute::get(fn (string $value): string => substr($value, 0, 5));
    }

    /**
     * The default end of the work day as "HH:MM".
     *
     * @return Attribute<string, string>
     */
    protected function defaultWorkDayEndsAt(): Attribute
    {
        return Attribute::get(fn (string $value): string => substr($value, 0, 5));
    }
}
