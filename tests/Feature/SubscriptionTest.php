<?php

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
