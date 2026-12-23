<?php

use App\Models\ApplicationSetting;
use App\Models\User;

function requireTwoFactor(bool $required = true): void
{
    ApplicationSetting::current()->update(['require_two_factor' => $required]);
}

test('when two-factor authentication is required, users without it are sent to the security page', function () {
    requireTwoFactor();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'))
        ->assertInertiaFlash('toast.type', 'warning');
});

test('users without two-factor authentication can still set it up and log out', function () {
    requireTwoFactor();
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk();
    $this->actingAs($user)->get(route('password.confirm'))->assertOk();
    $this->actingAs($user)->post(route('logout'))->assertRedirect();

    $this->assertGuest();
});

test('users with two-factor authentication are not redirected', function () {
    requireTwoFactor();

    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('dashboard'))
        ->assertOk();
});

test('when two-factor authentication is optional, nobody is redirected', function () {
    requireTwoFactor(false);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk();
});

test('guests are not affected', function () {
    requireTwoFactor();

    $this->get(route('login'))->assertOk();
});
