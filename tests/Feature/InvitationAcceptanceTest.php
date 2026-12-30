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
use App\Models\ApplicationSetting;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An open invitation to a new organisation, with the token from the email.
 */
function invitationTo(string $email = 'new@example.com', array $attributes = []): Invitation
{
    return Invitation::factory()->withToken('secret-token')->create(['email' => $email, ...$attributes]);
}

test('someone without an account sees the invitation with a form to choose a password', function () {
    $invitation = invitationTo();

    $this->get(route('invitations.show', 'secret-token'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Invitation')
            ->where('status', 'register')
            ->where('invitation.email', 'new@example.com')
            ->where('invitation.kind', 'organisation')
            ->where('invitation.name', $invitation->invitable->name)
        );
});

test('a new user registers through the invitation and joins the organisation', function () {
    $invitation = invitationTo(attributes: ['is_admin' => true]);
    $invitation->invitable->update(['members_can_create_groups' => true, 'members_can_invite_outsiders' => true]);
    ApplicationSetting::current()->update(['registration_open' => false, 'default_calendar_days' => 3]);

    $this->post(route('invitations.register', 'secret-token'), [
        'name' => 'New Person',
        'password' => 'a-good-password',
        'password_confirmation' => 'a-good-password',
    ])->assertRedirect(route('calendar'));

    $user = User::where('email', 'new@example.com')->sole();
    $pivot = $user->organisations()->sole()->pivot;

    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe('New Person')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->timeboxCalendar()->exists())->toBeTrue()
        ->and($user->settings->calendar_days)->toBe(3)
        ->and($pivot->is_admin)->toBeTrue()
        ->and($pivot->can_create_groups)->toBeTrue()
        ->and($pivot->can_invite_outsiders)->toBeTrue()
        ->and($invitation->fresh()->accepted_at)->not->toBeNull()
        ->and($user->subscriptions()->sole()->only(['type', 'trial', 'valid_until', 'paid_at']))
        ->toBe(['type' => SubscriptionType::Organisation, 'trial' => false, 'valid_until' => null, 'paid_at' => null]);
});

test('the email of a new user comes from the invitation, not the form', function () {
    invitationTo();

    $this->post(route('invitations.register', 'secret-token'), [
        'name' => 'New Person',
        'email' => 'other@example.com',
        'password' => 'a-good-password',
        'password_confirmation' => 'a-good-password',
    ]);

    expect(User::where('email', 'other@example.com')->exists())->toBeFalse()
        ->and(User::where('email', 'new@example.com')->exists())->toBeTrue();
});

test('registering needs a name and a confirmed password', function () {
    invitationTo();

    $this->post(route('invitations.register', 'secret-token'), ['name' => '', 'password' => 'x', 'password_confirmation' => 'y'])
        ->assertSessionHasErrors(['name', 'password']);

    expect(User::where('email', 'new@example.com')->exists())->toBeFalse();
});

test('an invitation link works only once, and not after it expired or was revoked', function (Closure $spoil) {
    $invitation = invitationTo();
    $spoil($invitation);

    $this->get(route('invitations.show', 'secret-token'))
        ->assertInertia(fn (Assert $page) => $page->component('auth/Invitation')->where('status', 'invalid'));

    $this->post(route('invitations.register', 'secret-token'), [
        'name' => 'New Person',
        'password' => 'a-good-password',
        'password_confirmation' => 'a-good-password',
    ])->assertNotFound();
})->with([
    'used' => [fn (Invitation $invitation) => $invitation->update(['accepted_at' => now()])],
    'declined' => [fn (Invitation $invitation) => $invitation->update(['declined_at' => now()])],
    'expired' => [fn (Invitation $invitation) => $invitation->update(['expires_at' => now()->subMinute()])],
    'revoked' => [fn (Invitation $invitation) => $invitation->delete()],
]);

test('an existing user has to log in to answer an invitation', function () {
    User::factory()->create(['email' => 'new@example.com']);
    invitationTo();

    $this->get(route('invitations.show', 'secret-token'))->assertRedirect(route('login'));
    $this->post(route('invitations.register', 'secret-token'), [
        'name' => 'Someone',
        'password' => 'a-good-password',
        'password_confirmation' => 'a-good-password',
    ])->assertNotFound();
});

test('an existing user who is logged in sees the invitation with accept and decline', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    $invitation = invitationTo();

    $this->actingAs($user)
        ->get(route('invitations.show', 'secret-token'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', 'answer')
            ->where('invitation.id', $invitation->id)
        );
});

test('someone logged in with another account is told to log out first', function () {
    invitationTo();

    $this->actingAs(User::factory()->create())
        ->get(route('invitations.show', 'secret-token'))
        ->assertInertia(fn (Assert $page) => $page->where('status', 'wrongAccount'));
});

test('an existing user accepts an invitation and joins the organisation', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    $invitation = invitationTo();

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation))
        ->assertRedirect(route('calendar'));

    $pivot = $user->organisations()->sole()->pivot;

    expect($user->organisations()->sole()->is($invitation->invitable))->toBeTrue()
        ->and($pivot->is_admin)->toBeFalse()
        ->and($pivot->can_create_groups)->toBeFalse()
        ->and($pivot->can_invite_outsiders)->toBeFalse()
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('an existing user declines an invitation', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    $invitation = invitationTo();

    $this->actingAs($user)
        ->post(route('invitations.decline', $invitation))
        ->assertRedirect(route('invitations.index'));

    expect($user->organisations()->exists())->toBeFalse()
        ->and($invitation->fresh()->declined_at)->not->toBeNull();
});

test('a member of another organisation accepts and belongs to both', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    $current = Organisation::factory()->create();
    $current->members()->attach($user);
    $invitation = invitationTo();

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('calendar'));

    expect($user->organisations()->pluck('organisations.id')->sort()->values()->all())
        ->toBe(collect([$current->id, $invitation->invitable_id])->sort()->values()->all())
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('accepting an invitation to an organisation the user already belongs to keeps their membership as it is', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    $invitation = invitationTo(attributes: ['is_admin' => true]);
    $invitation->invitable->members()->attach($user, ['can_create_groups' => true]);

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation))
        ->assertRedirect(route('calendar'));

    $pivot = $user->organisations()->sole()->pivot;

    expect($pivot->is_admin)->toBeFalse()
        ->and($pivot->can_create_groups)->toBeTrue()
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('only the invited person can answer an invitation', function () {
    $invitation = invitationTo();

    $this->actingAs(User::factory()->create())->post(route('invitations.accept', $invitation))->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('invitations.decline', $invitation))->assertForbidden();
});

test('users see their open invitations in the app', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    $open = invitationTo();
    Invitation::factory()->expired()->create(['email' => 'new@example.com']);

    $this->actingAs($user)
        ->get(route('invitations.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('invitations/Index')
            ->has('invitations', 1)
            ->where('invitations.0.id', $open->id)
            ->where('invitations.0.kind', 'organisation')
            ->where('invitations.0.name', $open->invitable->name)
        );
});

test('answering an invitation is possible before setting up required two-factor authentication', function () {
    ApplicationSetting::current()->update(['require_two_factor' => true]);
    $user = User::factory()->create(['email' => 'new@example.com']);
    invitationTo();

    $this->actingAs($user)->get(route('invitations.show', 'secret-token'))->assertOk();
});

/**
 * An open invitation to a group, with the token from the email.
 */
function groupInvitationTo(string $email = 'new@example.com', array $attributes = []): Invitation
{
    return Invitation::factory()->for(Group::factory(), 'invitable')->withToken('group-token')->create(['email' => $email, ...$attributes]);
}

test('a group invitation says it is for a group', function () {
    $invitation = groupInvitationTo();

    $this->get(route('invitations.show', 'group-token'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', 'register')
            ->where('invitation.kind', 'group')
            ->where('invitation.name', $invitation->invitable->name)
        );
});

test('a new user registers through a group invitation as a personal user in the group (1.6)', function () {
    $invitation = groupInvitationTo(attributes: ['is_admin' => true]);

    $this->post(route('invitations.register', 'group-token'), [
        'name' => 'New Person',
        'password' => 'a-good-password',
        'password_confirmation' => 'a-good-password',
    ])->assertRedirect(route('groups.show', $invitation->invitable));

    $user = User::where('email', 'new@example.com')->sole();

    expect($user->organisations()->exists())->toBeFalse()
        ->and($user->groups()->sole()->is($invitation->invitable))->toBeTrue()
        ->and($user->groups()->sole()->pivot->is_admin)->toBeTrue()
        ->and($invitation->fresh()->accepted_at)->not->toBeNull()
        ->and($user->subscriptions()->sole()->only(['type', 'trial', 'valid_until', 'paid_at']))
        ->toBe(['type' => SubscriptionType::Personal, 'trial' => false, 'valid_until' => null, 'paid_at' => null]);
});

test('a member of an organisation accepts a group invitation', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    Organisation::factory()->create()->members()->attach($user);
    $invitation = groupInvitationTo();

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('groups.show', $invitation->invitable));

    expect($user->groups()->sole()->is($invitation->invitable))->toBeTrue()
        ->and($user->groups()->sole()->pivot->is_admin)->toBeFalse();
});

test('an existing user declines a group invitation', function () {
    $user = User::factory()->create(['email' => 'new@example.com']);
    $invitation = groupInvitationTo();

    $this->actingAs($user)
        ->post(route('invitations.decline', $invitation))
        ->assertRedirect(route('invitations.index'));

    expect($user->groups)->toBeEmpty()
        ->and($invitation->fresh()->declined_at)->not->toBeNull();
});
