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

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\TimeboxItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * @property int $id
 * @property int $timebox_calendar_id
 * @property int|null $focus_item_id
 * @property string $title
 * @property string|null $description
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property CarbonImmutable|null $started_at When work on it started, a real moment in UTC (starts_at and ends_at are wall-clock times)
 * @property CarbonImmutable|null $alarm_at When its alarm goes, a real moment in UTC
 * @property CarbonImmutable|null $alarm_sent_at When its alarm went, a real moment in UTC
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['timebox_calendar_id', 'focus_item_id', 'title', 'description', 'starts_at', 'ends_at', 'started_at', 'alarm_at', 'alarm_sent_at'])]
class TimeboxItem extends Model
{
    /** @use HasFactory<TimeboxItemFactory> */
    use HasFactory;

    /** How many minutes before it begins a time box can be started. */
    public const int START_EARLY_MINUTES = 15;

    /**
     * Refuse to save a time block that does not end after it starts.
     */
    protected static function booted(): void
    {
        static::saving(function (TimeboxItem $timeboxItem): void {
            if ($timeboxItem->ends_at->lessThanOrEqualTo($timeboxItem->starts_at)) {
                throw new InvalidArgumentException('A timebox item must end after it starts.');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'started_at' => 'datetime',
            'alarm_at' => 'datetime',
            'alarm_sent_at' => 'datetime',
        ];
    }

    /**
     * Whether work on it can start now: from START_EARLY_MINUTES before it begins until it ends, in the owner's time
     * zone, when it isn't running and its alarm hasn't gone.
     */
    public function canBeStarted(UserSetting $settings): bool
    {
        $now = now();

        return $this->started_at === null
            && $this->alarm_sent_at === null
            && $now->greaterThanOrEqualTo($this->startableFrom($settings))
            && $now->lessThan($this->endMoment($settings));
    }

    /**
     * The real moment, in UTC, from which work on it can start: START_EARLY_MINUTES before it begins in the owner's
     * time zone. It can start until it ends (endMoment()).
     */
    public function startableFrom(UserSetting $settings): CarbonImmutable
    {
        return self::moment($this->starts_at, $settings)->subMinutes(self::START_EARLY_MINUTES);
    }

    /**
     * Whether work on it started and its alarm hasn't gone yet.
     */
    public function isRunning(): bool
    {
        return $this->started_at !== null && $this->alarm_sent_at === null;
    }

    /**
     * When the alarm of work on it goes: when it ends, or the owner's time for updating the log before that when they
     * reserve it. When that moment has already passed, as after a late start, the alarm goes when it ends.
     */
    public function alarmTime(UserSetting $settings): CarbonImmutable
    {
        $end = $this->endMoment($settings);
        $early = $end->subMinutes($settings->log_time_minutes);

        return $settings->reserve_log_time && $early->isAfter(now()) ? $early : $end;
    }

    /**
     * The real moment, in UTC, that it ends in the owner's time zone.
     */
    public function endMoment(UserSetting $settings): CarbonImmutable
    {
        return self::moment($this->ends_at, $settings);
    }

    /**
     * The real moment, in UTC, of a wall-clock time in the owner's time zone.
     */
    private static function moment(CarbonInterface $wallClock, UserSetting $settings): CarbonImmutable
    {
        return CarbonImmutable::parse($wallClock->format('Y-m-d H:i:s'), $settings->timezone)->utc();
    }

    /**
     * The calendar this time block is planned in.
     *
     * @return BelongsTo<TimeboxCalendar, $this>
     */
    public function timeboxCalendar(): BelongsTo
    {
        return $this->belongsTo(TimeboxCalendar::class);
    }

    /**
     * The focus item this time block is planned for, if any.
     *
     * @return BelongsTo<FocusItem, $this>
     */
    public function focusItem(): BelongsTo
    {
        return $this->belongsTo(FocusItem::class);
    }
}
