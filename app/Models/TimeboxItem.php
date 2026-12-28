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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['timebox_calendar_id', 'focus_item_id', 'title', 'description', 'starts_at', 'ends_at'])]
class TimeboxItem extends Model
{
    /** @use HasFactory<TimeboxItemFactory> */
    use HasFactory;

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
        ];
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
