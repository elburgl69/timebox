<?php

namespace App\Http\Controllers;

use App\Enums\SubscriptionType;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shows the payment page for the user's subscription that is awaiting payment.
 *
 * Online payment doesn't exist yet: this is where a payment provider's checkout
 * will be started, and its callback will set paid_at and valid_until.
 */
class SubscriptionPaymentController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $subscription = $user->subscriptions()
            ->awaitingPayment()
            ->latest('id')
            ->first();

        if ($subscription === null) {
            return to_route('dashboard');
        }

        return Inertia::render('subscription/Payment', [
            'subscription' => [
                'type' => $subscription->type->value,
                'created_at' => $subscription->created_at?->toDateString(),
            ],
            'membershipName' => $this->membershipName($user, $subscription),
        ]);
    }

    /**
     * The name of the group or organisation the subscription is for, if any.
     */
    private function membershipName(User $user, Subscription $subscription): ?string
    {
        return match ($subscription->type) {
            SubscriptionType::Personal => null,
            SubscriptionType::Group => $user->ownedGroups()->latest('id')->value('name'),
            SubscriptionType::Organisation => $user->organisations()
                ->wherePivot('is_admin', true)
                ->latest('organisations.id')
                ->value('name'),
        };
    }
}
