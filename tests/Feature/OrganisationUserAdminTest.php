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

use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\OrganisationInvitation;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An organisation with an administrator, and optionally more members.
 *
 * @return array{Organisation, User}
 */
function organisationWithAdmin(array $attributes = []): array
{
    $admin = User::factory()->create();
    $organisation = Organisation::factory()->create($attributes);
    $organisation->members()->attach($admin, ['is_admin' => true]);

    return [$organisation, $admin];
}

function addMember(Organisation $organisation, array $pivot = []): User
{
    $member = User::factory()->create();
    $organisation->members()->attach($member, $pivot);

    return $member;
}

test('an administrator sees the members, the open invitations and the seats', function () {
    [$organisation, $admin] = organisationWithAdmin(['seat_limit' => 5]);
    $member = addMember($organisation, ['can_create_groups' => true]);
    Invitation::factory()->for($organisation, 'invitable')->create(['email' => 'new@example.com', 'inviter_id' => $admin->id]);
    Invitation::factory()->for($organisation, 'invitable')->accepted()->create(['email' => 'done@example.com']);

    $this->actingAs($admin)
        ->get(route('organisation-users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/Users')
            ->where('organisation.name', $organisation->name)
            ->where('organisation.seatLimit', 5)
            ->where('organisation.seatsUsed', 3)
            ->has('members', 2)
            ->where('members.1.email', $member->email)
            ->where('members.1.canCreateGroups', true)
            ->where('members.0.isAdmin', true)
            ->where('members.0.isMe', true)
            ->has('invitations', 1)
            ->where('invitations.0.email', 'new@example.com')
            ->where('invitations.0.invitedBy', $admin->name)
        );
});

test('only administrators of the organisation can manage its users', function () {
    [$organisation] = organisationWithAdmin();
    $member = addMember($organisation);
    [, $otherAdmin] = organisationWithAdmin();

    $this->actingAs($member)->get(route('organisation-users.index'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('organisation-users.index'))->assertForbidden();
    $this->actingAs($otherAdmin)->patch(route('organisation-users.update', $member), ['is_admin' => true])->assertNotFound();
    $this->actingAs($otherAdmin)->delete(route('organisation-users.destroy', $member))->assertNotFound();
});

test('guests are sent to the login page from user admin', function () {
    $this->get(route('organisation-users.index'))->assertRedirect(route('login'));
});

test('an administrator invites someone by email, who gets a link with a one-time token', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin();

    $this->actingAs($admin)
        ->post(route('organisation-invitations.store'), ['email' => 'New.Person@Example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisation-users.index'));

    $invitation = Invitation::sole();

    expect($invitation->email)->toBe('new.person@example.com')
        ->and($invitation->invitable->is($organisation))->toBeTrue()
        ->and($invitation->inviter->is($admin))->toBeTrue()
        ->and($invitation->expires_at->isSameDay(now()->addDays(7)))->toBeTrue();

    Notification::assertSentOnDemand(OrganisationInvitation::class, function (OrganisationInvitation $notification, array $channels, object $notifiable) use ($invitation) {
        return $notifiable->routes['mail'] === 'new.person@example.com'
            && $invitation->token_hash === hash('sha256', $notification->token)
            && str_contains($notification->toMail($notifiable)->actionUrl, $notification->token);
    });
});

test('an invitation stores only a hash of its token', function () {
    [$invitation, $token] = Invitation::issue(Organisation::factory()->create(), 'a@example.com', User::factory()->create(), false);

    expect($invitation->token_hash)->not->toBe($token)
        ->and($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and(Invitation::findByToken($token)?->is($invitation))->toBeTrue()
        ->and(Invitation::findByToken('wrong'))->toBeNull();
});

test('an invitation is refused when', function (Closure $setUp, string $message) {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin(['seat_limit' => 3]);
    $setUp($organisation);

    $this->actingAs($admin)
        ->post(route('organisation-invitations.store'), ['email' => 'new@example.com', 'is_admin' => false])
        ->assertSessionHasErrors(['email' => $message]);

    Notification::assertNothingSent();
})->with([
    'the person was already invited' => [
        fn (Organisation $organisation) => Invitation::factory()->for($organisation, 'invitable')->create(['email' => 'new@example.com']),
        'This person has already been invited.',
    ],
    'the person is in an organisation' => [
        fn () => Organisation::factory()->create()->members()->attach(User::factory()->create(['email' => 'new@example.com'])),
        'This person is already a member of an organisation.',
    ],
    'all seats are taken' => [
        function (Organisation $organisation) {
            addMember($organisation);
            Invitation::factory()->for($organisation, 'invitable')->create();
        },
        'All seats of your organisation are taken.',
    ],
]);

test('expired invitations don\'t take a seat', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin(['seat_limit' => 2]);
    Invitation::factory()->for($organisation, 'invitable')->expired()->create();

    $this->actingAs($admin)
        ->post(route('organisation-invitations.store'), ['email' => 'new@example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors();
});

test('resending an invitation replaces its token and extends it', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin();
    $invitation = Invitation::factory()->for($organisation, 'invitable')->expired()->withToken('old-token')->create();

    $this->actingAs($admin)
        ->post(route('organisation-invitations.resend', $invitation))
        ->assertRedirect(route('organisation-users.index'));

    expect(Invitation::findByToken('old-token'))->toBeNull()
        ->and($invitation->fresh()->expires_at->isFuture())->toBeTrue();
    Notification::assertSentOnDemandTimes(OrganisationInvitation::class, 1);
});

test('revoking an invitation deletes it and frees its seat', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $invitation = Invitation::factory()->for($organisation, 'invitable')->create();

    $this->actingAs($admin)
        ->delete(route('organisation-invitations.destroy', $invitation))
        ->assertRedirect(route('organisation-users.index'));

    expect(Invitation::count())->toBe(0)
        ->and($organisation->seatsUsed())->toBe(1);
});

test('administrators can\'t touch another organisation\'s invitations', function () {
    [, $admin] = organisationWithAdmin();
    $invitation = Invitation::factory()->create();

    $this->actingAs($admin)->post(route('organisation-invitations.resend', $invitation))->assertNotFound();
    $this->actingAs($admin)->delete(route('organisation-invitations.destroy', $invitation))->assertNotFound();
});

test('an administrator changes a member\'s role and group right', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $member = addMember($organisation);

    $this->actingAs($admin)
        ->patch(route('organisation-users.update', $member), ['is_admin' => true, 'can_create_groups' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisation-users.index'));

    $pivot = $organisation->members()->whereKey($member->id)->sole()->pivot;

    expect($pivot->is_admin)->toBeTrue()
        ->and($pivot->can_create_groups)->toBeTrue();
});

test('the last administrator can\'t be demoted, removed or leave', function () {
    [$organisation, $admin] = organisationWithAdmin();

    $this->actingAs($admin)
        ->patch(route('organisation-users.update', $admin), ['is_admin' => false])
        ->assertSessionHasErrors(['is_admin' => 'An organisation needs at least one administrator.']);
    $this->actingAs($admin)
        ->delete(route('organisation-users.destroy', $admin))
        ->assertSessionHasErrors(['user' => 'An organisation needs at least one administrator.']);
    $this->actingAs($admin)
        ->delete(route('organisation-membership.destroy'))
        ->assertSessionHasErrors(['organisation' => 'An organisation needs at least one administrator.']);

    expect($organisation->admins()->count())->toBe(1);
});

test('removing a member keeps their account', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $member = addMember($organisation);

    $this->actingAs($admin)
        ->delete(route('organisation-users.destroy', $member))
        ->assertRedirect(route('organisation-users.index'));

    expect($organisation->members()->count())->toBe(1)
        ->and($member->fresh())->not->toBeNull();
});

test('a member can leave their organisation', function () {
    [$organisation] = organisationWithAdmin();
    $member = addMember($organisation);

    $this->actingAs($member)
        ->delete(route('organisation-membership.destroy'))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($member->organisation())->toBeNull();
});

test('an administrator edits the organisation settings', function () {
    [$organisation, $admin] = organisationWithAdmin();

    $this->actingAs($admin)
        ->get(route('organisation-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/Settings')
            ->where('settings', [
                'name' => $organisation->name,
                'members_can_create_groups' => false,
                'members_can_invite_outsiders' => false,
            ])
        );

    $this->actingAs($admin)
        ->patch(route('organisation-settings.update'), [
            'name' => 'Renamed BV',
            'members_can_create_groups' => true,
            'members_can_invite_outsiders' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisation-settings.edit'));

    $organisation->refresh();

    expect($organisation->name)->toBe('Renamed BV')
        ->and($organisation->members_can_create_groups)->toBeTrue()
        ->and($organisation->members_can_invite_outsiders)->toBeTrue();
});

test('members can\'t edit the organisation settings', function () {
    [$organisation] = organisationWithAdmin();

    $this->actingAs(addMember($organisation))->get(route('organisation-settings.edit'))->assertForbidden();
});

test('the pages know who manages an organisation and who has invitations waiting', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $member = addMember($organisation);
    $invitee = User::factory()->create(['email' => 'invitee@example.com']);
    Invitation::factory()->create(['email' => 'invitee@example.com']);
    Invitation::factory()->expired()->create(['email' => 'invitee@example.com']);

    $this->actingAs($admin)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canManageOrganisation', true)->where('auth.pendingInvitationCount', 0));
    $this->actingAs($member)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canManageOrganisation', false));
    $this->actingAs($invitee)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingInvitationCount', 1));
});

test('the profile shows the user\'s organisation, and whether they may leave it', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $member = addMember($organisation);

    $this->actingAs($member)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('organisation', [
            'name' => $organisation->name,
            'isAdmin' => false,
            'canLeave' => true,
        ]));
    $this->actingAs($admin)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('organisation.canLeave', false));
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('organisation', null));
});
