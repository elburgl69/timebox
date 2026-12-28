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

use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A group that a person creates and invites others to (requirements 1.4–1.6). Its administrators
 * (the pivot's is_admin, starting with the creator) manage it; there is always at least one.
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property int|null $owner_id The user who created the group; null once their account is deleted
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'code', 'owner_id'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    /**
     * Give every new group a unique group code (requirement 1.5).
     */
    protected static function booted(): void
    {
        static::creating(function (Group $group): void {
            if (blank($group->code)) {
                $group->code = static::generateUniqueCode();
            }
        });
    }

    /**
     * Generate a group code that no other group uses yet.
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /**
     * The user who created the group.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * The users who have joined the group; the pivot's is_admin marks administrators.
     *
     * @return BelongsToMany<User, $this, GroupMembership>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(GroupMembership::class)
            ->withPivot('is_admin')
            ->withTimestamps();
    }

    /**
     * The members who manage the group.
     *
     * @return BelongsToMany<User, $this, GroupMembership>
     */
    public function admins(): BelongsToMany
    {
        return $this->members()->wherePivot('is_admin', true);
    }

    /**
     * The invitations to join the group, in any state.
     *
     * @return MorphMany<Invitation, $this>
     */
    public function invitations(): MorphMany
    {
        return $this->morphMany(Invitation::class, 'invitable');
    }

    /**
     * Whether the user is a member of this group, administrator or not.
     */
    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    /**
     * Whether the user is one of this group's administrators.
     */
    public function hasAdmin(User $user): bool
    {
        return $this->admins()->whereKey($user->id)->exists();
    }

    /**
     * Whether this member is the group's only administrator, who can't step down.
     */
    public function isLastAdmin(User $user): bool
    {
        return $this->admins()->count() === 1 && $this->hasAdmin($user);
    }
}
