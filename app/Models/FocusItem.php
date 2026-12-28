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

use App\Enums\FocusStatus;
use Database\Factories\FocusItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 * @property int $position Position among its parent's sub items, from 1.
 * @property Carbon|null $accepted_at When the assignee accepted it; null while a delegated item waits for an answer.
 * @property int|null $declined_by_id Who declined it or gave it back, until it is assigned again or closed.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['parent_id', 'creating_user_id', 'user_id', 'title', 'description', 'is_group', 'due_at', 'status', 'position'])]
class FocusItem extends Model
{
    /** @use HasFactory<FocusItemFactory> */
    use HasFactory;

    /** The format the focus item dialog exchanges a due date in. */
    public const string DUE_AT_FORMAT = 'Y-m-d H:i';

    /**
     * A new sub item, or one given another parent, goes to the end of its parent's sub items. Top-level items
     * are ordered per user in `focus_item_list_positions`.
     *
     * Assigning an item to someone else makes it wait for their answer again, and the marker of who declined it
     * goes once it is assigned again or closed.
     */
    protected static function booted(): void
    {
        static::creating(function (FocusItem $focusItem): void {
            if ($focusItem->parent_id !== null && ! $focusItem->position) {
                $focusItem->position = self::nextPosition($focusItem->parent_id);
            }
        });

        static::updating(function (FocusItem $focusItem): void {
            if ($focusItem->isDirty('parent_id') && ! $focusItem->isDirty('position')) {
                $focusItem->position = $focusItem->parent_id === null ? 0 : self::nextPosition($focusItem->parent_id);
            }

            if ($focusItem->isDirty('user_id') && ! $focusItem->isDirty('accepted_at')) {
                $focusItem->accepted_at = null;
            }

            $isClosing = $focusItem->isDirty('status') && $focusItem->status === FocusStatus::Closed;

            if (($focusItem->isDirty('user_id') || $isClosing) && ! $focusItem->isDirty('declined_by_id')) {
                $focusItem->declined_by_id = null;
            }
        });
    }

    /**
     * The position after the last sub item of the parent.
     */
    public static function nextPosition(int $parentId): int
    {
        return (int) self::query()->where('parent_id', $parentId)->max('position') + 1;
    }

    /**
     * Whether the item is delegated to someone other than its creator who hasn't accepted it yet.
     */
    public function isPending(): bool
    {
        return $this->user_id !== $this->creating_user_id && $this->accepted_at === null;
    }

    /**
     * The items delegated to the user that wait for their answer.
     *
     * @param  Builder<FocusItem>  $query
     */
    #[Scope]
    protected function pendingFor(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id)
            ->whereColumn('creating_user_id', '<>', 'user_id')
            ->whereNull('accepted_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'position' => 'integer',
            'due_at' => 'datetime',
            'accepted_at' => 'datetime',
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

    /**
     * The user who declined this focus item or gave it back, shown to its creator.
     *
     * @return BelongsTo<User, $this>
     */
    public function declinedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declined_by_id');
    }
}
