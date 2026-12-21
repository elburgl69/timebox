<?php

use App\Enums\SubscriptionType;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

/**
 * A valid registration payload, with the given fields overridden.
 *
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function registration(array $overrides = []): array
{
    return [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'membership_type' => 'personal',
        ...$overrides,
    ];
}

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register and are sent to the payment page', function () {
    $response = $this->post(route('register.store'), registration());

    $this->assertAuthenticated();
    $response->assertRedirect(route('subscription.payment', absolute: false));
});

test('new users get a timebox calendar and default settings', function () {
    $this->post(route('register.store'), registration());

    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->timeboxCalendar)->not->toBeNull()
        ->and($user->settings)->not->toBeNull()
        ->and($user->settings->refresh()->calendar_days)->toBe(5);
});

test('new users get an unpaid subscription for the chosen membership model', function (SubscriptionType $type) {
    $this->post(route('register.store'), registration([
        'membership_type' => $type->value,
        'group_name' => 'Book club',
        'organisation_name' => 'Acme',
    ]))->assertSessionHasNoErrors();

    $subscription = User::where('email', 'test@example.com')->firstOrFail()->subscriptions()->sole();

    expect($subscription->type)->toBe($type)
        ->and($subscription->trial)->toBeFalse()
        ->and($subscription->valid_until)->toBeNull()
        ->and($subscription->isAwaitingPayment())->toBeTrue();
})->with(SubscriptionType::cases());

test('personal users get no group or organisation', function () {
    $this->post(route('register.store'), registration(['group_name' => 'Ignored']));

    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->groups)->toBeEmpty()
        ->and($user->organisations)->toBeEmpty();
});

test('group users create a group they own and belong to', function () {
    $this->post(route('register.store'), registration([
        'membership_type' => 'group',
        'group_name' => 'Book club',
    ]));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    $group = $user->ownedGroups()->sole();

    expect($group->name)->toBe('Book club')
        ->and($group->code)->toMatch('/^[A-Z0-9]{8}$/')
        ->and($user->groups->pluck('id')->all())->toBe([$group->id]);
});

test('organisation users create an organisation they administer', function () {
    $this->post(route('register.store'), registration([
        'membership_type' => 'organisation',
        'organisation_name' => 'Acme',
    ]));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    $organisation = $user->organisations()->sole();

    expect($organisation->name)->toBe('Acme')
        ->and($organisation->pivot->is_admin)->toBeTrue();
});

test('registration is rejected without a valid membership model', function (array $overrides, string $field) {
    $this->post(route('register.store'), registration($overrides))
        ->assertSessionHasErrors($field);

    $this->assertGuest();
})->with([
    'missing membership model' => [['membership_type' => ''], 'membership_type'],
    'unknown membership model' => [['membership_type' => 'family'], 'membership_type'],
    'group without a name' => [['membership_type' => 'group', 'group_name' => ''], 'group_name'],
    'group name too long' => [['membership_type' => 'group', 'group_name' => str_repeat('a', 81)], 'group_name'],
    'organisation without a name' => [['membership_type' => 'organisation', 'organisation_name' => ''], 'organisation_name'],
]);
