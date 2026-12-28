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

use App\Enums\SubscriptionType;
use App\Models\Subscription;
use App\Models\User;

test('a subscription belongs to a user and stores its dates', function () {
    $user = User::factory()->create();

    $subscription = Subscription::factory()->for($user)->create([
        'valid_until' => '2027-12-31',
        'paid_at' => '2027-01-01',
    ]);

    $subscription->refresh();

    expect($subscription->user->is($user))->toBeTrue()
        ->and($user->subscriptions->pluck('id')->all())->toBe([$subscription->id])
        ->and($subscription->valid_until->toDateString())->toBe('2027-12-31')
        ->and($subscription->paid_at->toDateString())->toBe('2027-01-01');
});

test('a subscription stores every type from the requirements', function (SubscriptionType $type) {
    $subscription = Subscription::factory()->create(['type' => $type]);

    expect($subscription->refresh()->type)->toBe($type);
})->with(SubscriptionType::cases());

test('a new subscription is not a trial and is unpaid', function () {
    $subscription = Subscription::factory()->create();

    $subscription->refresh();

    expect($subscription->trial)->toBeFalse()
        ->and($subscription->paid_at)->toBeNull();
});

test('a subscription awaiting payment has no validity date yet', function () {
    $subscription = Subscription::factory()->awaitingPayment()->create();

    $subscription->refresh();

    expect($subscription->valid_until)->toBeNull()
        ->and($subscription->isAwaitingPayment())->toBeTrue();
});

test('paid and trial subscriptions are not awaiting payment', function (array $attributes) {
    $subscription = Subscription::factory()->create($attributes);

    expect($subscription->isAwaitingPayment())->toBeFalse();
})->with([
    'paid' => [['paid_at' => '2027-01-01']],
    'trial' => [['trial' => true]],
]);
