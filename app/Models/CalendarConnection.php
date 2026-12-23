<?php

namespace App\Models;

use Database\Factories\CalendarConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's connection to their Outlook calendar through Microsoft Graph: the account and its OAuth tokens,
 * which are stored encrypted. Appointments themselves are never stored; they are fetched when the calendar loads.
 *
 * @property int $id
 * @property int $user_id
 * @property string $provider Only "microsoft" for now.
 * @property string $account_id The Microsoft account's id.
 * @property string|null $account_email
 * @property string|null $account_name
 * @property string $access_token
 * @property string|null $refresh_token
 * @property Carbon $token_expires_at
 * @property bool $needs_reconnect Set when the refresh token no longer works; the user has to connect again.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'provider',
    'account_id',
    'account_email',
    'account_name',
    'access_token',
    'refresh_token',
    'token_expires_at',
    'needs_reconnect',
])]
#[Hidden(['access_token', 'refresh_token'])]
class CalendarConnection extends Model
{
    /** @use HasFactory<CalendarConnectionFactory> */
    use HasFactory;

    public const string MICROSOFT = 'microsoft';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'needs_reconnect' => 'boolean',
        ];
    }

    /**
     * Whether Outlook calendars can be connected: only when the Microsoft app is configured.
     */
    public static function microsoftIsConfigured(): bool
    {
        return filled(config('services.microsoft.client_id')) && filled(config('services.microsoft.client_secret'));
    }

    /**
     * The user this connection belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
