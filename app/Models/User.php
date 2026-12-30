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

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use NotificationChannels\WebPush\HasPushSubscriptions;

/**
 * @property int $id
 * @property string $name
 * @property string|null $roepnaam
 * @property string|null $tussenvoegsel
 * @property string|null $naam
 * @property string|null $adres
 * @property string|null $postcode
 * @property string|null $woonplaats
 * @property string|null $mobiel
 * @property string|null $telefoon
 * @property string|null $land
 * @property bool $beheerder
 * @property string|null $locale The chosen language (App\Enums\Locale), null for the default
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'email', 'password',
    'roepnaam', 'tussenvoegsel', 'naam', 'adres', 'postcode', 'woonplaats', 'mobiel', 'telefoon', 'land', 'locale',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'beheerder' => 'boolean',
        ];
    }

    /**
     * The focus items currently assigned to this user.
     *
     * @return HasMany<FocusItem, $this>
     */
    public function focusItems(): HasMany
    {
        return $this->hasMany(FocusItem::class);
    }

    /**
     * The focus items this user created.
     *
     * @return HasMany<FocusItem, $this>
     */
    public function createdFocusItems(): HasMany
    {
        return $this->hasMany(FocusItem::class, 'creating_user_id');
    }

    /**
     * The focus items this user created or accepted: the items in their focus item list. Items delegated to
     * them that they haven't accepted yet aren't in it.
     *
     * @return Builder<FocusItem>
     */
    public function visibleFocusItems(): Builder
    {
        return FocusItem::query()->where(fn (Builder $query) => $query
            ->where('creating_user_id', $this->id)
            ->orWhere(fn (Builder $query) => $query->where('user_id', $this->id)->whereNotNull('accepted_at')));
    }

    /**
     * The focus items delegated to this user that wait for them to accept or decline them (requirements 2.3
     * and 2.4).
     *
     * @return Builder<FocusItem>
     */
    public function pendingFocusItems(): Builder
    {
        return FocusItem::query()->pendingFor($this);
    }

    /**
     * Where the top-level items of this user's focus item list stand.
     *
     * @return HasMany<FocusItemListPosition, $this>
     */
    public function focusItemListPositions(): HasMany
    {
        return $this->hasMany(FocusItemListPosition::class);
    }

    /**
     * The user's personal timebox calendar.
     *
     * @return HasOne<TimeboxCalendar, $this>
     */
    public function timeboxCalendar(): HasOne
    {
        return $this->hasOne(TimeboxCalendar::class);
    }

    /**
     * The time blocks planned in the user's timebox calendar.
     *
     * @return HasManyThrough<TimeboxItem, TimeboxCalendar, $this>
     */
    public function timeboxItems(): HasManyThrough
    {
        return $this->hasManyThrough(TimeboxItem::class, TimeboxCalendar::class);
    }

    /**
     * The user's timebox preferences.
     *
     * @return HasOne<UserSetting, $this>
     */
    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    /**
     * The user's timebox preferences, created with the application's defaults if the user has none yet.
     */
    public function timeboxSettings(): UserSetting
    {
        if ($this->settings === null) {
            $this->setRelation('settings', $this->settings()
                ->create(ApplicationSetting::current()->newUserSettingDefaults())
                ->refresh());
        }

        return $this->settings;
    }

    /**
     * The user's subscriptions.
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The groups this user created.
     *
     * @return HasMany<Group, $this>
     */
    public function ownedGroups(): HasMany
    {
        return $this->hasMany(Group::class, 'owner_id');
    }

    /**
     * The groups this user is a member of; the pivot's is_admin marks the ones they manage.
     *
     * @return BelongsToMany<Group, $this, GroupMembership>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)
            ->using(GroupMembership::class)
            ->withPivot('is_admin')
            ->withTimestamps();
    }

    /**
     * Whether this user may create groups: anyone on their own (requirement 1.4), and a member of organisations
     * only when every one of them allows it: they administer it, or it gave them the right (requirement 1.12).
     */
    public function canCreateGroups(): bool
    {
        return $this->organisations()->get()->every(function (Organisation $organisation): bool {
            /** @var OrganisationMembership $membership */
            $membership = $organisation->getRelation('pivot');

            return $membership->is_admin || $membership->can_create_groups;
        });
    }

    /**
     * The first of this user's organisations that doesn't let them invite this email address to a group, or null
     * when they all do (requirement 1.13). An organisation lets its administrators, and the members it gave the
     * right, invite anyone; its other members only people who belong to it too.
     */
    public function organisationRefusingGroupInvitationOf(string $email): ?Organisation
    {
        return $this->organisations()
            ->orderBy('name')
            ->get()
            ->first(function (Organisation $organisation) use ($email): bool {
                /** @var OrganisationMembership $membership */
                $membership = $organisation->getRelation('pivot');

                return ! $membership->is_admin
                    && ! $membership->can_invite_outsiders
                    && ! $organisation->members()->where('email', $email)->exists();
            });
    }

    /**
     * The invitations for this user's email address that can still be accepted.
     *
     * @return Builder<Invitation>
     */
    public function pendingInvitations(): Builder
    {
        return Invitation::query()->open()->forEmail($this->email);
    }

    /**
     * The organisations this user belongs to; the pivot's is_admin marks the ones they administer.
     *
     * @return BelongsToMany<Organisation, $this, OrganisationMembership>
     */
    public function organisations(): BelongsToMany
    {
        return $this->belongsToMany(Organisation::class)
            ->using(OrganisationMembership::class)
            ->withPivot('is_admin', 'can_create_groups', 'can_invite_outsiders')
            ->withTimestamps();
    }

    /**
     * The organisations this user administers, whose User admin they open.
     *
     * @return BelongsToMany<Organisation, $this, OrganisationMembership>
     */
    public function administeredOrganisations(): BelongsToMany
    {
        return $this->organisations()->wherePivot('is_admin', true);
    }

    /**
     * The user's connection to their Outlook calendar, if they connected one.
     *
     * @return HasOne<CalendarConnection, $this>
     */
    public function calendarConnection(): HasOne
    {
        return $this->hasOne(CalendarConnection::class);
    }

    /**
     * The users this user can assign a focus item to (requirement 2.3): themselves,
     * and the members of the groups and organisations they belong to.
     *
     * @return Builder<User>
     */
    public function assignableUsers(): Builder
    {
        $groupIds = $this->groups()->pluck('groups.id');
        $organisationIds = $this->organisations()->pluck('organisations.id');

        return User::query()
            ->whereKey($this->id)
            ->orWhereHas('groups', fn (Builder $query) => $query->whereKey($groupIds))
            ->orWhereHas('organisations', fn (Builder $query) => $query->whereKey($organisationIds));
    }
}
