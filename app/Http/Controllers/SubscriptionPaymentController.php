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
    /**
     * Show the payment page for the user's latest subscription that awaits payment, or send them to the calendar when
     * none does.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $subscription = $user->subscriptions()
            ->awaitingPayment()
            ->latest('id')
            ->first();

        if ($subscription === null) {
            return to_route('calendar');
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
