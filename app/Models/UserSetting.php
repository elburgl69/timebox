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

use App\Support\CalendarWindow;
use Database\Factories\UserSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's timebox preferences (requirement 5.7), one row per user.
 *
 * @property int $id
 * @property int $user_id
 * @property int $new_item_minutes
 * @property int $calendar_interval_minutes
 * @property int $calendar_days
 * @property string $work_day_starts_at
 * @property string $work_day_ends_at
 * @property list<int> $workdays ISO weekday numbers, 1 (Monday) to 7 (Sunday)
 * @property string $timezone The user's time zone, e.g. Europe/Amsterdam: it decides which day is today, and Outlook appointments are shown in it
 * @property bool $use_available_time A dropped focus item also ends no later than the end of the work day; new_item_minutes is its maximum length either way
 * @property bool $reserve_log_time The alarm of a started time box goes log_time_minutes before its end, to leave time for updating the log
 * @property int $log_time_minutes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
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
])]
class UserSetting extends Model
{
    /** @use HasFactory<UserSettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'new_item_minutes' => 'integer',
            'calendar_interval_minutes' => 'integer',
            'calendar_days' => 'integer',
            'workdays' => 'array',
            'use_available_time' => 'boolean',
            'reserve_log_time' => 'boolean',
            'log_time_minutes' => 'integer',
        ];
    }

    /**
     * The start of the work day as "HH:MM".
     *
     * @return Attribute<string, string>
     */
    protected function workDayStartsAt(): Attribute
    {
        return Attribute::get(fn (string $value): string => substr($value, 0, 5));
    }

    /**
     * The end of the work day as "HH:MM".
     *
     * @return Attribute<string, string>
     */
    protected function workDayEndsAt(): Attribute
    {
        return Attribute::get(fn (string $value): string => substr($value, 0, 5));
    }

    /**
     * The settings as the timebox settings page edits them.
     *
     * @return array{new_item_minutes: int, calendar_interval_minutes: int, calendar_days: int, work_day_starts_at: string, work_day_ends_at: string, workdays: list<int>, timezone: string, use_available_time: bool, reserve_log_time: bool, log_time_minutes: int}
     */
    public function toForm(): array
    {
        return [
            'new_item_minutes' => $this->new_item_minutes,
            'calendar_interval_minutes' => $this->calendar_interval_minutes,
            'calendar_days' => $this->calendar_days,
            'work_day_starts_at' => $this->work_day_starts_at,
            'work_day_ends_at' => $this->work_day_ends_at,
            'workdays' => $this->workdays,
            'timezone' => $this->timezone,
            'use_available_time' => $this->use_available_time,
            'reserve_log_time' => $this->reserve_log_time,
            'log_time_minutes' => $this->log_time_minutes,
        ];
    }

    /**
     * The work days in FullCalendar numbering (0 = Sunday), for highlighting work hours.
     *
     * @return list<int>
     */
    public function fullCalendarWorkdays(): array
    {
        return CalendarWindow::toFullCalendarWeekdays($this->workdays);
    }

    /**
     * Today in the user's time zone, at midnight as a wall-clock time like the calendar's times: the application
     * runs in UTC, where it can still be yesterday or already be tomorrow.
     */
    public function today(): Carbon
    {
        return Carbon::parse(now($this->timezone)->toDateString());
    }

    /**
     * The user these settings belong to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
