<?php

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

test('users with nothing to pay are sent to the dashboard', function () {
    $user = User::factory()->create();
    Subscription::factory()->for($user)->create(['paid_at' => now()]);

    $this->actingAs($user)
        ->get(route('subscription.payment'))
        ->assertRedirect(route('dashboard'));
});
