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

use App\Notifications\GroupInvitation;
use App\Notifications\OrganisationInvitation;
use Carbon\CarbonInterface;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use LogicException;

/**
 * An invitation to join an organisation or a group, sent by email. Only a hash of its
 * secret token is stored: the token itself is in the link the invitee gets, and nowhere else.
 *
 * @property int $id
 * @property string $invitable_type
 * @property int $invitable_id
 * @property string $email Lowercase
 * @property int|null $inviter_id
 * @property bool $is_admin The role the invitee gets: administrator or member
 * @property string $token_hash SHA-256 of the token
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $declined_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model $invitable
 * @property-read User|null $inviter
 */
#[Fillable(['email', 'inviter_id', 'is_admin', 'token_hash', 'expires_at', 'accepted_at', 'declined_at'])]
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'declined_at' => 'datetime',
        ];
    }

    /**
     * Invite an email address, valid for the application's number of days. Returns the
     * invitation and its token, which goes into the email and is not stored.
     *
     * It replaces any earlier unanswered invitation of the address to the same organisation or group, an expired one
     * included, so resending that one can't make a second open invitation that takes another seat.
     *
     * @return array{Invitation, string}
     */
    public static function issue(Organisation|Group $invitable, string $email, User $inviter, bool $isAdmin): array
    {
        $invitable->invitations()->unanswered()->forEmail($email)->delete();

        $token = Str::random(64);

        $invitation = new self([
            'email' => Str::lower($email),
            'inviter_id' => $inviter->id,
            'is_admin' => $isAdmin,
            'token_hash' => self::hashToken($token),
            'expires_at' => self::newExpiry(),
        ]);
        $invitation->invitable()->associate($invitable)->save();

        return [$invitation, $token];
    }

    /**
     * Email the invitation with the link that carries its token, in the language of whoever sends it.
     */
    public function send(string $token): void
    {
        $mail = $this->target() instanceof Group
            ? new GroupInvitation($this, $token)
            : new OrganisationInvitation($this, $token);

        Notification::route('mail', $this->email)->notify($mail->locale(app()->getLocale()));
    }

    /**
     * Give the invitation a new token and expiry date, so the old link stops working.
     */
    public function renew(): string
    {
        $token = Str::random(64);

        $this->update(['token_hash' => self::hashToken($token), 'expires_at' => self::newExpiry()]);

        return $token;
    }

    /**
     * The invitation a link's token belongs to, whatever its state.
     */
    public static function findByToken(string $token): ?self
    {
        return self::query()->where('token_hash', self::hashToken($token))->first();
    }

    /**
     * The SHA-256 hash of an invitation token, as `token_hash` stores it. The token itself is only in the emailed link.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * When an invitation that is issued or renewed now expires: after the application's number of invitation days.
     */
    private static function newExpiry(): CarbonInterface
    {
        return now()->addDays(ApplicationSetting::current()->invitation_valid_days);
    }

    /**
     * Whether the invitation can still be accepted: not answered and not expired.
     */
    public function isOpen(): bool
    {
        return $this->accepted_at === null && $this->declined_at === null && $this->expires_at->isFuture();
    }

    /**
     * Only invitations that can still be accepted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('declined_at')->where('expires_at', '>', now());
    }

    /**
     * Only invitations that haven't been answered, expired or not.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unanswered(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('declined_at');
    }

    /**
     * Only invitations for this email address.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forEmail(Builder $query, string $email): void
    {
        $query->where('email', Str::lower($email));
    }

    /**
     * What the invitation is for: an organisation or a group.
     *
     * @return MorphTo<Model, $this>
     */
    public function invitable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The organisation or group this invitation is for.
     */
    public function target(): Organisation|Group
    {
        $invitable = $this->invitable;

        if (! $invitable instanceof Organisation && ! $invitable instanceof Group) {
            throw new LogicException('Invitation '.$this->id.' is not for an organisation or a group.');
        }

        return $invitable;
    }

    /**
     * The organisation this invitation is for; only for organisation invitations.
     */
    public function organisation(): Organisation
    {
        $target = $this->target();

        if (! $target instanceof Organisation) {
            throw new LogicException('Invitation '.$this->id.' is not for an organisation.');
        }

        return $target;
    }

    /**
     * The administrator who sent the invitation, of the organisation or the group.
     *
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter_id');
    }
}
