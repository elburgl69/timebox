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

/**
 * A new user who is a member of the organisation.
 *
 * @param  array<string, bool>  $pivot  Membership columns such as `is_admin`, `can_create_groups` and `can_invite_outsiders`.
 */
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
        ->get(route('organisation-users.index', $organisation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/Users')
            ->where('organisation.id', $organisation->id)
            ->where('organisation.name', $organisation->name)
            ->where('organisation.seatLimit', 5)
            ->where('organisation.seatsUsed', 3)
            ->has('members', 2)
            ->where('members.1.email', $member->email)
            ->where('members.1.canCreateGroups', true)
            ->where('members.1.canInviteOutsiders', false)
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
    [$otherOrganisation, $otherAdmin] = organisationWithAdmin();

    $this->actingAs($member)->get(route('organisation-users.index', $organisation))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('organisation-users.index', $organisation))->assertForbidden();
    $this->actingAs($otherAdmin)->get(route('organisation-users.index', $organisation))->assertForbidden();
    $this->actingAs($otherAdmin)->patch(route('organisation-users.update', [$organisation, $member]), ['is_admin' => true])->assertForbidden();
    $this->actingAs($otherAdmin)->delete(route('organisation-users.destroy', [$organisation, $member]))->assertForbidden();
    $this->actingAs($otherAdmin)->patch(route('organisation-users.update', [$otherOrganisation, $member]), ['is_admin' => true])->assertNotFound();
    $this->actingAs($otherAdmin)->delete(route('organisation-users.destroy', [$otherOrganisation, $member]))->assertNotFound();

    expect($organisation->members()->whereKey($member->id)->sole()->pivot->is_admin)->toBeFalse();
});

test('an administrator of two organisations manages each at its own address', function () {
    [$alpha, $admin] = organisationWithAdmin(['name' => 'Alpha']);
    $beta = Organisation::factory()->create(['name' => 'Beta']);
    $beta->members()->attach($admin, ['is_admin' => true]);
    $betaMember = addMember($beta);

    $this->actingAs($admin)
        ->get(route('organisation-users.index', $beta))
        ->assertInertia(fn (Assert $page) => $page
            ->where('organisation.name', 'Beta')
            ->has('members', 2)
            ->where('auth.administeredOrganisations', [
                ['id' => $alpha->id, 'name' => 'Alpha'],
                ['id' => $beta->id, 'name' => 'Beta'],
            ])
        );

    $this->actingAs($admin)
        ->patch(route('organisation-users.update', [$beta, $betaMember]), ['can_create_groups' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisation-users.index', $beta));

    expect($beta->members()->whereKey($betaMember->id)->sole()->pivot->can_create_groups)->toBeTrue()
        ->and($alpha->members()->count())->toBe(1);
});

test('guests are sent to the login page from user admin', function () {
    $this->get(route('organisation-users.index', Organisation::factory()->create()))->assertRedirect(route('login'));
});

test('an administrator invites someone by email, who gets a link with a one-time token', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin();

    $this->actingAs($admin)
        ->post(route('organisation-invitations.store', $organisation), ['email' => 'New.Person@Example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisation-users.index', $organisation));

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
        ->post(route('organisation-invitations.store', $organisation), ['email' => 'new@example.com', 'is_admin' => false])
        ->assertSessionHasErrors(['email' => $message]);

    Notification::assertNothingSent();
})->with([
    'the person was already invited' => [
        fn (Organisation $organisation) => Invitation::factory()->for($organisation, 'invitable')->create(['email' => 'new@example.com']),
        'This person has already been invited.',
    ],
    'the person is already a member' => [
        fn (Organisation $organisation) => $organisation->members()->attach(User::factory()->create(['email' => 'new@example.com'])),
        'This person is already a member of this organisation.',
    ],
    'all seats are taken' => [
        function (Organisation $organisation) {
            addMember($organisation);
            Invitation::factory()->for($organisation, 'invitable')->create();
        },
        'All seats of your organisation are taken.',
    ],
]);

test('someone in another organisation can be invited', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin();
    Organisation::factory()->create()->members()->attach(User::factory()->create(['email' => 'new@example.com']));

    $this->actingAs($admin)
        ->post(route('organisation-invitations.store', $organisation), ['email' => 'new@example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors();

    Notification::assertSentOnDemandTimes(OrganisationInvitation::class, 1);
});

test('expired invitations don\'t take a seat', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin(['seat_limit' => 2]);
    Invitation::factory()->for($organisation, 'invitable')->expired()->create();

    $this->actingAs($admin)
        ->post(route('organisation-invitations.store', $organisation), ['email' => 'new@example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors();
});

test('resending an invitation replaces its token and extends it', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin();
    $invitation = Invitation::factory()->for($organisation, 'invitable')->expired()->withToken('old-token')->create();

    $this->actingAs($admin)
        ->post(route('organisation-invitations.resend', [$organisation, $invitation]))
        ->assertRedirect(route('organisation-users.index', $organisation));

    expect(Invitation::findByToken('old-token'))->toBeNull()
        ->and($invitation->fresh()->expires_at->isFuture())->toBeTrue();
    Notification::assertSentOnDemandTimes(OrganisationInvitation::class, 1);
});

test('inviting an address again replaces its expired invitation, so it can\'t be resent next to the new one', function () {
    Notification::fake();
    [$organisation, $admin] = organisationWithAdmin(['seat_limit' => 3]);
    $expired = Invitation::factory()->for($organisation, 'invitable')->expired()->create(['email' => 'sam@example.com']);
    $declined = Invitation::factory()->for($organisation, 'invitable')->create(['email' => 'sam@example.com', 'declined_at' => now()->subWeek()]);

    $this->actingAs($admin)
        ->post(route('organisation-invitations.store', $organisation), ['email' => 'sam@example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors();

    expect($expired->fresh())->toBeNull()
        ->and($declined->fresh())->not->toBeNull()
        ->and($organisation->invitations()->unanswered()->forEmail('sam@example.com')->count())->toBe(1)
        ->and($organisation->seatsUsed())->toBe(2);
});

test('revoking an invitation deletes it and frees its seat', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $invitation = Invitation::factory()->for($organisation, 'invitable')->create();

    $this->actingAs($admin)
        ->delete(route('organisation-invitations.destroy', [$organisation, $invitation]))
        ->assertRedirect(route('organisation-users.index', $organisation));

    expect(Invitation::count())->toBe(0)
        ->and($organisation->seatsUsed())->toBe(1);
});

test('administrators can\'t touch another organisation\'s invitations', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $invitation = Invitation::factory()->create();

    $this->actingAs($admin)->post(route('organisation-invitations.resend', [$organisation, $invitation]))->assertNotFound();
    $this->actingAs($admin)->delete(route('organisation-invitations.destroy', [$organisation, $invitation]))->assertNotFound();
    $this->actingAs($admin)->post(route('organisation-invitations.resend', [$invitation->invitable, $invitation]))->assertForbidden();
    $this->actingAs($admin)->delete(route('organisation-invitations.destroy', [$invitation->invitable, $invitation]))->assertForbidden();

    expect(Invitation::count())->toBe(1);
});

test('an administrator changes a member\'s role and rights', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $member = addMember($organisation);

    $this->actingAs($admin)
        ->patch(route('organisation-users.update', [$organisation, $member]), ['is_admin' => true, 'can_create_groups' => true, 'can_invite_outsiders' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisation-users.index', $organisation));

    $pivot = $organisation->members()->whereKey($member->id)->sole()->pivot;

    expect($pivot->is_admin)->toBeTrue()
        ->and($pivot->can_create_groups)->toBeTrue()
        ->and($pivot->can_invite_outsiders)->toBeTrue();
});

test('the last administrator can\'t be demoted, removed or leave', function () {
    [$organisation, $admin] = organisationWithAdmin();

    $this->actingAs($admin)
        ->patch(route('organisation-users.update', [$organisation, $admin]), ['is_admin' => false])
        ->assertSessionHasErrors(['is_admin' => 'An organisation needs at least one administrator.']);
    $this->actingAs($admin)
        ->delete(route('organisation-users.destroy', [$organisation, $admin]))
        ->assertSessionHasErrors(['user' => 'An organisation needs at least one administrator.']);
    $this->actingAs($admin)
        ->delete(route('organisation-membership.destroy', $organisation))
        ->assertSessionHasErrors(['organisation' => 'An organisation needs at least one administrator.']);

    expect($organisation->admins()->count())->toBe(1);
});

test('removing a member keeps their account', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $member = addMember($organisation);

    $this->actingAs($admin)
        ->delete(route('organisation-users.destroy', [$organisation, $member]))
        ->assertRedirect(route('organisation-users.index', $organisation));

    expect($organisation->members()->count())->toBe(1)
        ->and($member->fresh())->not->toBeNull();
});

test('a member can leave their organisation', function () {
    [$organisation] = organisationWithAdmin();
    $member = addMember($organisation);

    $this->actingAs($member)
        ->delete(route('organisation-membership.destroy', $organisation))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($member->organisations()->exists())->toBeFalse();
});

test('leaving one organisation keeps the others', function () {
    [$first] = organisationWithAdmin();
    [$second] = organisationWithAdmin();
    $member = addMember($first);
    $second->members()->attach($member);

    $this->actingAs($member)
        ->delete(route('organisation-membership.destroy', $first))
        ->assertSessionHasNoErrors();

    expect($member->organisations()->pluck('organisations.id')->all())->toBe([$second->id]);
});

test('someone can\'t leave an organisation they don\'t belong to', function () {
    [$organisation] = organisationWithAdmin();

    $this->actingAs(User::factory()->create())
        ->delete(route('organisation-membership.destroy', $organisation))
        ->assertNotFound();
});

test('an administrator edits the organisation settings', function () {
    [$organisation, $admin] = organisationWithAdmin();

    $this->actingAs($admin)
        ->get(route('organisation-settings.edit', $organisation))
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/Settings')
            ->where('organisation', ['id' => $organisation->id, 'name' => $organisation->name])
            ->where('settings', [
                'name' => $organisation->name,
                'members_can_create_groups' => false,
                'members_can_invite_outsiders' => false,
            ])
        );

    $this->actingAs($admin)
        ->patch(route('organisation-settings.update', $organisation), [
            'name' => 'Renamed BV',
            'members_can_create_groups' => true,
            'members_can_invite_outsiders' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisation-settings.edit', $organisation));

    $organisation->refresh();

    expect($organisation->name)->toBe('Renamed BV')
        ->and($organisation->members_can_create_groups)->toBeTrue()
        ->and($organisation->members_can_invite_outsiders)->toBeTrue();
});

test('members can\'t edit the organisation settings', function () {
    [$organisation] = organisationWithAdmin();

    $this->actingAs(addMember($organisation))->get(route('organisation-settings.edit', $organisation))->assertForbidden();
});

test('the pages know which organisations the user manages and whether invitations are waiting', function () {
    [$organisation, $admin] = organisationWithAdmin();
    $member = addMember($organisation);
    $invitee = User::factory()->create(['email' => 'invitee@example.com']);
    Invitation::factory()->create(['email' => 'invitee@example.com']);
    Invitation::factory()->expired()->create(['email' => 'invitee@example.com']);

    $this->actingAs($admin)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.administeredOrganisations', [['id' => $organisation->id, 'name' => $organisation->name]])
            ->where('auth.pendingInvitationCount', 0));
    $this->actingAs($member)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.administeredOrganisations', []));
    $this->actingAs($invitee)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingInvitationCount', 1));
});

test('the profile lists the user\'s organisations, and whether they may leave each', function () {
    [$beta, $admin] = organisationWithAdmin(['name' => 'Beta']);
    $member = addMember($beta);
    $alpha = Organisation::factory()->create(['name' => 'Alpha']);
    $alpha->members()->attach($admin);

    $this->actingAs($member)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('organisations', [
            ['id' => $beta->id, 'name' => 'Beta', 'isAdmin' => false, 'canLeave' => true],
        ]));
    $this->actingAs($admin)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('organisations', [
            ['id' => $alpha->id, 'name' => 'Alpha', 'isAdmin' => false, 'canLeave' => true],
            ['id' => $beta->id, 'name' => 'Beta', 'isAdmin' => true, 'canLeave' => false],
        ]));
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('organisations', []));
});
