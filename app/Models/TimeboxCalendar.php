<?php

namespace App\Models;

use Database\Factories\TimeboxCalendarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id'])]
class TimeboxCalendar extends Model
{
    /** @use HasFactory<TimeboxCalendarFactory> */
    use HasFactory;

    /**
     * The user this calendar belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The time blocks planned in this calendar.
     *
     * @return HasMany<TimeboxItem, $this>
     */
    public function timeboxItems(): HasMany
    {
        return $this->hasMany(TimeboxItem::class);
    }
}
