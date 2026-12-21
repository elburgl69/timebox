<?php

namespace App\Models;

use App\Enums\SubscriptionType;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property SubscriptionType $type
 * @property Carbon|null $valid_until
 * @property bool $trial
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'type', 'valid_until', 'trial', 'paid_at'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SubscriptionType::class,
            'valid_until' => 'date',
            'trial' => 'boolean',
            'paid_at' => 'date',
        ];
    }

    /**
     * The user who holds this subscription.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Only subscriptions that still have to be paid: not a trial and no payment recorded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingPayment(Builder $query): void
    {
        $query->where('trial', false)->whereNull('paid_at');
    }

    /**
     * Whether the subscription still has to be paid: not a trial and no payment recorded.
     */
    public function isAwaitingPayment(): bool
    {
        return ! $this->trial && $this->paid_at === null;
    }
}
