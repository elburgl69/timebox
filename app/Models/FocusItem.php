<?php

namespace App\Models;

use App\Enums\FocusStatus;
use Database\Factories\FocusItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property int $creating_user_id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property bool $is_group
 * @property Carbon|null $due_at
 * @property FocusStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['parent_id', 'creating_user_id', 'user_id', 'title', 'description', 'is_group', 'due_at', 'status'])]
class FocusItem extends Model
{
    /** @use HasFactory<FocusItemFactory> */
    use HasFactory;

    /** The format the focus item dialog exchanges a due date in. */
    public const string DUE_AT_FORMAT = 'Y-m-d H:i';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'due_at' => 'datetime',
            'status' => FocusStatus::class,
        ];
    }

    /**
     * The focus item this item is a sub item of.
     *
     * @return BelongsTo<FocusItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(FocusItem::class, 'parent_id');
    }

    /**
     * The sub items of this focus item.
     *
     * @return HasMany<FocusItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(FocusItem::class, 'parent_id');
    }

    /**
     * The progress log of this focus item, oldest first.
     *
     * @return HasMany<FocusLogEntry, $this>
     */
    public function logEntries(): HasMany
    {
        return $this->hasMany(FocusLogEntry::class)->orderBy('logged_at')->orderBy('id');
    }

    /**
     * The time blocks planned for this focus item.
     *
     * @return HasMany<TimeboxItem, $this>
     */
    public function timeboxItems(): HasMany
    {
        return $this->hasMany(TimeboxItem::class);
    }

    /**
     * The user who created this focus item.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creating_user_id');
    }

    /**
     * The user this focus item is currently assigned to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
