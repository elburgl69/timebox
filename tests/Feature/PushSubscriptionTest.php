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

use App\Models\User;
use App\Notifications\TestAlarm;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\PushSubscription;

/**
 * A device's push subscription as the browser gives it (PushSubscription.toJSON()).
 *
 * @return array<string, mixed>
 */
function pushSubscription(string $endpoint = 'https://push.example.com/send/device-1'): array
{
    return [
        'endpoint' => $endpoint,
        'keys' => ['p256dh' => 'public-key-of-the-device', 'auth' => 'auth-secret'],
        'contentEncoding' => 'aes128gcm',
    ];
}

test('a user stores the push subscription of their device', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('push-subscriptions.store'), pushSubscription())
        ->assertNoContent();

    $subscription = $user->pushSubscriptions()->sole();

    expect($subscription->endpoint)->toBe('https://push.example.com/send/device-1')
        ->and($subscription->public_key)->toBe('public-key-of-the-device')
        ->and($subscription->auth_token)->toBe('auth-secret');
});

test('a device that someone else used before moves to the user who stores it', function () {
    $previous = User::factory()->create();
    $previous->updatePushSubscription('https://push.example.com/send/device-1', 'old-key', 'old-auth');
    $user = User::factory()->create();

    $this->actingAs($user)->postJson(route('push-subscriptions.store'), pushSubscription())->assertNoContent();

    expect($previous->pushSubscriptions()->exists())->toBeFalse()
        ->and($user->pushSubscriptions()->sole()->public_key)->toBe('public-key-of-the-device');
});

test('a user removes the push subscription of their device, not someone else\'s', function () {
    $user = User::factory()->create();
    $user->updatePushSubscription('https://push.example.com/send/device-1', 'key', 'auth');
    $other = User::factory()->create();
    $other->updatePushSubscription('https://push.example.com/send/device-2', 'key', 'auth');

    $this->actingAs($user)
        ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => 'https://push.example.com/send/device-2'])
        ->assertNoContent();
    $this->actingAs($user)
        ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => 'https://push.example.com/send/device-1'])
        ->assertNoContent();

    expect($user->pushSubscriptions()->exists())->toBeFalse()
        ->and($other->pushSubscriptions()->exists())->toBeTrue();
});

test('a push subscription needs an https endpoint and the device\'s keys', function (string $field, mixed $value) {
    $subscription = pushSubscription();
    data_set($subscription, $field, $value);

    $this->actingAs(User::factory()->create())
        ->postJson(route('push-subscriptions.store'), $subscription)
        ->assertJsonValidationErrors($field);

    expect(PushSubscription::count())->toBe(0);
})->with([
    'no endpoint' => ['endpoint', null],
    'not https' => ['endpoint', 'http://push.example.com/send/device-1'],
    'no public key' => ['keys.p256dh', null],
    'no auth secret' => ['keys.auth', null],
    'unknown encoding' => ['contentEncoding', 'rot13'],
]);

test('a user sends a test alarm to their devices', function () {
    config(['webpush.vapid.public_key' => 'test-public-key', 'webpush.vapid.private_key' => 'test-private-key']);
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('push-subscriptions.test'))
        ->assertNoContent();

    Notification::assertSentTo($user, TestAlarm::class);
});

test('guests cannot store, remove or test push subscriptions', function () {
    $this->postJson(route('push-subscriptions.store'), pushSubscription())->assertUnauthorized();
    $this->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => 'https://push.example.com/send/device-1'])->assertUnauthorized();
    $this->postJson(route('push-subscriptions.test'))->assertUnauthorized();
});
