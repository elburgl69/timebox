<?php

namespace App\Models;

use Database\Factories\FocusItemListPositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Where a focus item stands among the top-level items of one user's focus item list. Each user orders their
 * own list; an item without a row for the user goes to the end of it.
 *
 * @property int $id
 * @property int $user_id
 * @property int $focus_item_id
 * @property int $position From 1.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'focus_item_id', 'position'])]
class FocusItemListPosition extends Model
{
    /** @use HasFactory<FocusItemListPositionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * The user whose list this is.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The focus item placed in the list.
     *
     * @return BelongsTo<FocusItem, $this>
     */
    public function focusItem(): BelongsTo
    {
        return $this->belongsTo(FocusItem::class);
    }
}
