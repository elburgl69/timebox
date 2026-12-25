<?php

namespace App\Models;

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
use Illuminate\Support\Str;
use LogicException;

/**
 * An invitation to join an organisation (and later a group), sent by email. Only a hash of its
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
     * @return array{Invitation, string}
     */
    public static function issue(Organisation $invitable, string $email, User $inviter, bool $isAdmin): array
    {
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

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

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
     * What the invitation is for: an organisation now, a group later.
     *
     * @return MorphTo<Model, $this>
     */
    public function invitable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The organisation this invitation is for. Only organisations are invited to so far.
     */
    public function organisation(): Organisation
    {
        $invitable = $this->invitable;

        if (! $invitable instanceof Organisation) {
            throw new LogicException('Invitation '.$this->id.' is not for an organisation.');
        }

        return $invitable;
    }

    /**
     * The administrator who sent the invitation.
     *
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter_id');
    }
}
