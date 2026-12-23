<?php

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
 * @property bool $show_weekends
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
    'show_weekends',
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
            'show_weekends' => 'boolean',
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
     * @return array{new_item_minutes: int, calendar_interval_minutes: int, calendar_days: int, work_day_starts_at: string, work_day_ends_at: string, workdays: list<int>, show_weekends: bool}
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
            'show_weekends' => $this->show_weekends,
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
     * The user these settings belong to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
