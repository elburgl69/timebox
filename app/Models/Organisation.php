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

use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * An organisation account with administrators and users (requirements 1.7–1.13).
 *
 * @property int $id
 * @property string $name
 * @property int|null $seat_limit How many members (and open invitations) it may have; null is unlimited (requirement 1.8, without payment yet)
 * @property bool $members_can_create_groups Whether new members may create groups (requirement 1.12)
 * @property bool $members_can_invite_outsiders Whether new members may invite people outside the organisation to groups (requirement 1.13)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $members_count Loaded by withSeatsUsed()
 * @property-read int|null $open_invitations_count Loaded by withSeatsUsed()
 */
#[Fillable(['name', 'seat_limit', 'members_can_create_groups', 'members_can_invite_outsiders'])]
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seat_limit' => 'integer',
            'members_can_create_groups' => 'boolean',
            'members_can_invite_outsiders' => 'boolean',
        ];
    }

    /**
     * The users in the organisation; the pivot's is_admin marks administrators.
     *
     * @return BelongsToMany<User, $this, OrganisationMembership>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(OrganisationMembership::class)
            ->withPivot('is_admin', 'can_create_groups', 'can_invite_outsiders')
            ->withTimestamps();
    }

    /**
     * The organisation's administrators (requirement 1.9).
     *
     * @return BelongsToMany<User, $this, OrganisationMembership>
     */
    public function admins(): BelongsToMany
    {
        return $this->members()->wherePivot('is_admin', true);
    }

    /**
     * The invitations to join the organisation, in any state.
     *
     * @return MorphMany<Invitation, $this>
     */
    public function invitations(): MorphMany
    {
        return $this->morphMany(Invitation::class, 'invitable');
    }

    /**
     * The invitations that can still be accepted, which take a seat each.
     *
     * @return MorphMany<Invitation, $this>
     */
    public function openInvitations(): MorphMany
    {
        return $this->invitations()->open();
    }

    /**
     * The open invitations to become one of its administrators.
     *
     * @return MorphMany<Invitation, $this>
     */
    public function openAdministratorInvitations(): MorphMany
    {
        return $this->openInvitations()->where('is_admin', true);
    }

    /**
     * The seats taken: members, and invitations that can still be accepted. Counted when asked, unless the
     * organisation was loaded withSeatsUsed().
     */
    public function seatsUsed(): int
    {
        return ($this->members_count ?? $this->members()->count())
            + ($this->open_invitations_count ?? $this->openInvitations()->count());
    }

    /**
     * Count the seats in the same query, for a list of organisations.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSeatsUsed(Builder $query): void
    {
        $query->withCount(['members', 'openInvitations']);
    }

    /**
     * Whether someone else can be invited: the organisation has no seat limit, or uses fewer seats than it has
     * (requirement 1.8).
     */
    public function hasFreeSeat(): bool
    {
        return $this->seat_limit === null || $this->seatsUsed() < $this->seat_limit;
    }

    /**
     * Whether this member is the organisation's only administrator, who can't step down (requirement 1.9).
     */
    public function isLastAdmin(User $user): bool
    {
        return $this->admins()->count() === 1 && $this->admins()->whereKey($user->id)->exists();
    }
}
