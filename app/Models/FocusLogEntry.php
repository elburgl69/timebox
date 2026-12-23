<?php

namespace App\Models;

use Database\Factories\FocusLogEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $focus_item_id
 * @property int $user_id
 * @property Carbon $logged_at
 * @property string $log
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['focus_item_id', 'user_id', 'logged_at', 'log'])]
class FocusLogEntry extends Model
{
    /** @use HasFactory<FocusLogEntryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
        ];
    }

    /**
     * The focus item this log entry is about.
     *
     * @return BelongsTo<FocusItem, $this>
     */
    public function focusItem(): BelongsTo
    {
        return $this->belongsTo(FocusItem::class);
    }

    /**
     * The user who wrote this log entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
