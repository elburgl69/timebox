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
use App\Models\Group;
use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('subscription.payment'))->assertRedirect(route('login'));
});

test('users with a subscription awaiting payment see the payment page', function () {
    $user = User::factory()->create();
    Subscription::factory()->for($user)->awaitingPayment()->create(['type' => SubscriptionType::Personal]);

    $this->actingAs($user)
        ->get(route('subscription.payment'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('subscription/Payment')
            ->where('subscription.type', 'personal')
            ->where('membershipName', null),
        );
});

test('the payment page names the group or organisation being paid for', function (SubscriptionType $type, string $name) {
    $user = User::factory()->create();
    Subscription::factory()->for($user)->awaitingPayment()->create(['type' => $type]);
    Group::factory()->for($user, 'owner')->create(['name' => 'Book club']);
    Organisation::factory()->create(['name' => 'Acme'])->members()->attach($user, ['is_admin' => true]);

    $this->actingAs($user)
        ->get(route('subscription.payment'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('subscription.type', $type->value)
            ->where('membershipName', $name),
        );
})->with([
    'group' => [SubscriptionType::Group, 'Book club'],
    'organisation' => [SubscriptionType::Organisation, 'Acme'],
]);

test('users with nothing to pay are sent to the calendar', function () {
    $user = User::factory()->create();
    Subscription::factory()->for($user)->create(['paid_at' => now()]);

    $this->actingAs($user)
        ->get(route('subscription.payment'))
        ->assertRedirect(route('calendar'));
});
