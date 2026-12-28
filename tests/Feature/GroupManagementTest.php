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

use App\Models\Group;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\GroupInvitation;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A group with an administrator, as creating one through the app makes it.
 *
 * @return array{Group, User}
 */
function groupWithAdmin(array $attributes = []): array
{
    $admin = User::factory()->create();
    $group = Group::factory()->for($admin, 'owner')->create($attributes);
    $group->members()->attach($admin, ['is_admin' => true]);

    return [$group, $admin];
}

/**
 * A new user who is a member of the group, and one of its administrators when asked.
 */
function addGroupMember(Group $group, bool $isAdmin = false): User
{
    $member = User::factory()->create();
    $group->members()->attach($member, ['is_admin' => $isAdmin]);

    return $member;
}

/**
 * A user in an organisation, with the given membership.
 */
function organisationMember(Organisation $organisation, array $pivot = []): User
{
    $user = User::factory()->create();
    $organisation->members()->attach($user, $pivot);

    return $user;
}

/**
 * A user in a new organisation for each of the given memberships.
 */
function memberOfOrganisations(array ...$pivots): User
{
    $user = User::factory()->create();

    foreach ($pivots as $pivot) {
        Organisation::factory()->create()->members()->attach($user, $pivot);
    }

    return $user;
}

test('the groups page lists the groups the user belongs to', function () {
    [$group, $admin] = groupWithAdmin(['name' => 'Book club']);
    addGroupMember($group);
    [$other] = groupWithAdmin(['name' => 'Walking club']);
    $other->members()->attach($admin);

    $this->actingAs($admin)
        ->get(route('groups.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/Index')
            ->where('canCreateGroups', true)
            ->has('groups', 2)
            ->where('groups.0.name', 'Book club')
            ->where('groups.0.memberCount', 2)
            ->where('groups.0.isAdmin', true)
            ->where('groups.1.isAdmin', false)
        );
});

test('guests are sent to the login page from groups', function () {
    $this->get(route('groups.index'))->assertRedirect(route('login'));
});

test('a user creates a group and becomes its administrator', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('groups.store'), ['name' => 'Running club']);

    $group = Group::sole();
    $response->assertRedirect(route('groups.show', $group));
    expect($group->name)->toBe('Running club')
        ->and($group->owner->is($user))->toBeTrue()
        ->and($group->admins()->sole()->is($user))->toBeTrue();
});

test('a group needs a name of at most 80 characters', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('groups.store'), ['name' => str_repeat('a', 81)])
        ->assertSessionHasErrors('name');

    expect(Group::count())->toBe(0);
});

test('who may create groups', function (Closure $makeUser, bool $allowed) {
    $user = $makeUser();

    $this->actingAs($user)
        ->get(route('groups.index'))
        ->assertInertia(fn (Assert $page) => $page->where('canCreateGroups', $allowed));

    $response = $this->actingAs($user)->post(route('groups.store'), ['name' => 'Club']);

    $allowed ? $response->assertRedirect() : $response->assertForbidden();
    expect(Group::count())->toBe($allowed ? 1 : 0);
})->with([
    'a personal user (1.4)' => [fn () => User::factory()->create(), true],
    'an organisation member with the right (1.12)' => [fn () => organisationMember(Organisation::factory()->create(), ['can_create_groups' => true]), true],
    'an organisation member without it' => [fn () => organisationMember(Organisation::factory()->create()), false],
    'an organisation administrator' => [fn () => organisationMember(Organisation::factory()->create(), ['is_admin' => true]), true],
    'a member of two organisations that both allow it' => [fn () => memberOfOrganisations(['can_create_groups' => true], ['is_admin' => true]), true],
    'a member of two organisations, one of which doesn\'t allow it' => [fn () => memberOfOrganisations(['is_admin' => true], []), false],
]);

test('members see the group, administrators also its invitations', function () {
    [$group, $admin] = groupWithAdmin();
    $member = addGroupMember($group);
    Invitation::factory()->for($group, 'invitable')->create(['email' => 'new@example.com', 'inviter_id' => $admin->id]);

    $this->actingAs($admin)
        ->get(route('groups.show', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/Show')
            ->where('group.name', $group->name)
            ->where('group.isAdmin', true)
            ->has('members', 2)
            ->where('members.0.isMe', true)
            ->where('members.1.email', $member->email)
            ->has('invitations', 1)
            ->where('invitations.0.email', 'new@example.com')
        );

    $this->actingAs($member)
        ->get(route('groups.show', $group))
        ->assertInertia(fn (Assert $page) => $page
            ->where('group.isAdmin', false)
            ->has('members', 2)
            ->where('invitations', [])
        );
});

test('people outside a group cannot see or change it', function () {
    [$group] = groupWithAdmin();
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->get(route('groups.show', $group))->assertForbidden();
    $this->actingAs($outsider)->patch(route('groups.update', $group), ['name' => 'Mine'])->assertForbidden();
    $this->actingAs($outsider)->delete(route('groups.destroy', $group))->assertForbidden();
    $this->actingAs($outsider)->post(route('group-invitations.store', $group), ['email' => 'a@example.com', 'is_admin' => false])->assertForbidden();
});

test('members who are not administrators cannot manage the group', function () {
    [$group, $admin] = groupWithAdmin();
    $member = addGroupMember($group);

    $this->actingAs($member)->patch(route('groups.update', $group), ['name' => 'Mine'])->assertForbidden();
    $this->actingAs($member)->delete(route('groups.destroy', $group))->assertForbidden();
    $this->actingAs($member)->patch(route('group-members.update', [$group, $admin]), ['is_admin' => false])->assertForbidden();
    $this->actingAs($member)->delete(route('group-members.destroy', [$group, $admin]))->assertForbidden();
    $this->actingAs($member)->post(route('group-invitations.store', $group), ['email' => 'a@example.com', 'is_admin' => false])->assertForbidden();
});

test('an administrator renames the group', function () {
    [$group, $admin] = groupWithAdmin();

    $this->actingAs($admin)
        ->patch(route('groups.update', $group), ['name' => 'New name'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('groups.show', $group));

    expect($group->fresh()->name)->toBe('New name');
});

test('an administrator deletes the group with its invitations', function () {
    [$group, $admin] = groupWithAdmin();
    $member = addGroupMember($group);
    Invitation::factory()->for($group, 'invitable')->create();

    $this->actingAs($admin)
        ->delete(route('groups.destroy', $group))
        ->assertRedirect(route('groups.index'));

    expect(Group::count())->toBe(0)
        ->and(Invitation::count())->toBe(0)
        ->and($member->fresh()->groups)->toBeEmpty();
});

test('an administrator makes a member administrator', function () {
    [$group, $admin] = groupWithAdmin();
    $member = addGroupMember($group);

    $this->actingAs($admin)
        ->patch(route('group-members.update', [$group, $member]), ['is_admin' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('groups.show', $group));

    expect($group->admins()->whereKey($member->id)->exists())->toBeTrue();
});

test('a group keeps at least one administrator', function () {
    [$group, $admin] = groupWithAdmin();
    addGroupMember($group);

    $this->actingAs($admin)
        ->patch(route('group-members.update', [$group, $admin]), ['is_admin' => false])
        ->assertSessionHasErrors(['is_admin' => 'A group needs at least one administrator.']);

    $this->actingAs($admin)
        ->delete(route('group-members.destroy', [$group, $admin]))
        ->assertSessionHasErrors(['user' => 'A group needs at least one administrator.']);

    $this->actingAs($admin)
        ->delete(route('group-membership.destroy', $group))
        ->assertSessionHasErrors(['group' => 'A group needs at least one administrator.']);

    expect($group->admins()->sole()->is($admin))->toBeTrue();
});

test('an administrator removes a member, who keeps their account', function () {
    [$group, $admin] = groupWithAdmin();
    $member = addGroupMember($group);

    $this->actingAs($admin)
        ->delete(route('group-members.destroy', [$group, $member]))
        ->assertRedirect(route('groups.show', $group));

    expect($group->members()->whereKey($member->id)->exists())->toBeFalse()
        ->and($member->fresh())->not->toBeNull();
});

test('changing someone who is not a member gives 404', function () {
    [$group, $admin] = groupWithAdmin();
    $stranger = User::factory()->create();

    $this->actingAs($admin)->patch(route('group-members.update', [$group, $stranger]), ['is_admin' => true])->assertNotFound();
    $this->actingAs($admin)->delete(route('group-members.destroy', [$group, $stranger]))->assertNotFound();
});

test('a member leaves a group', function () {
    [$group] = groupWithAdmin();
    $member = addGroupMember($group);

    $this->actingAs($member)
        ->delete(route('group-membership.destroy', $group))
        ->assertRedirect(route('groups.index'));

    expect($group->members()->whereKey($member->id)->exists())->toBeFalse();
});

test('an administrator invites someone by email, who gets a link', function () {
    Notification::fake();
    [$group, $admin] = groupWithAdmin();

    $this->actingAs($admin)
        ->post(route('group-invitations.store', $group), ['email' => 'New@Example.com', 'is_admin' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('groups.show', $group));

    $invitation = Invitation::sole();

    expect($invitation->invitable->is($group))->toBeTrue()
        ->and($invitation->email)->toBe('new@example.com')
        ->and($invitation->is_admin)->toBeTrue();

    Notification::assertSentOnDemand(GroupInvitation::class, function (GroupInvitation $notification, array $channels, object $notifiable) use ($invitation, $group) {
        $mail = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === 'new@example.com'
            && $invitation->token_hash === hash('sha256', $notification->token)
            && str_contains($mail->actionUrl, $notification->token)
            && str_contains($mail->subject, $group->name);
    });
});

test('a group invitation is refused when', function (Closure $setUp, string $message) {
    Notification::fake();
    [$group, $admin] = groupWithAdmin();
    $setUp($group);

    $this->actingAs($admin)
        ->post(route('group-invitations.store', $group), ['email' => 'new@example.com', 'is_admin' => false])
        ->assertSessionHasErrors(['email' => $message]);

    Notification::assertNothingSent();
})->with([
    'the person was already invited' => [
        fn (Group $group) => Invitation::factory()->for($group, 'invitable')->create(['email' => 'new@example.com']),
        'This person has already been invited.',
    ],
    'the person is already a member' => [
        fn (Group $group) => $group->members()->attach(User::factory()->create(['email' => 'new@example.com'])),
        'This person is already a member of the group.',
    ],
]);

test('an invitation to another group or organisation does not count', function () {
    Notification::fake();
    [$group, $admin] = groupWithAdmin();
    Invitation::factory()->create(['email' => 'new@example.com']);
    Invitation::factory()->for(Group::factory(), 'invitable')->create(['email' => 'new@example.com']);

    $this->actingAs($admin)
        ->post(route('group-invitations.store', $group), ['email' => 'new@example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors();
});

test('an organisation member invites people from outside it to groups only with the right to (1.13)', function (array $membership, bool $inviteeInOrganisation, bool $allowed) {
    Notification::fake();
    // The organisation-wide switch is only the default for new members: the member's own right decides.
    $organisation = Organisation::factory()->create(['name' => 'Acme', 'members_can_invite_outsiders' => true]);
    $inviter = organisationMember($organisation, ['can_create_groups' => true, ...$membership]);
    $group = Group::factory()->for($inviter, 'owner')->create();
    $group->members()->attach($inviter, ['is_admin' => true]);

    if ($inviteeInOrganisation) {
        $organisation->members()->attach(User::factory()->create(['email' => 'colleague@example.com']));
    }

    $response = $this->actingAs($inviter)
        ->post(route('group-invitations.store', $group), ['email' => 'colleague@example.com', 'is_admin' => false]);

    $allowed
        ? $response->assertSessionHasNoErrors()
        : $response->assertSessionHasErrors(['email' => 'Acme only lets you invite its own members to groups.']);
})->with([
    'outsider, without the right' => [[], false, false],
    'colleague, without the right' => [[], true, true],
    'outsider, with the right' => [['can_invite_outsiders' => true], false, true],
    'outsider, by an organisation administrator' => [['is_admin' => true], false, true],
]);

test('a member of several organisations invites only people who belong to each one that restricts them', function () {
    Notification::fake();
    $acme = Organisation::factory()->create(['name' => 'Acme']);
    $beta = Organisation::factory()->create(['name' => 'Beta']);
    $inviter = organisationMember($acme, ['can_create_groups' => true]);
    $beta->members()->attach($inviter, ['can_create_groups' => true, 'can_invite_outsiders' => true]);
    $acme->members()->attach(User::factory()->create(['email' => 'acme@example.com']));
    $beta->members()->attach(User::factory()->create(['email' => 'beta@example.com']));
    $group = Group::factory()->for($inviter, 'owner')->create();
    $group->members()->attach($inviter, ['is_admin' => true]);

    $this->actingAs($inviter)
        ->post(route('group-invitations.store', $group), ['email' => 'beta@example.com', 'is_admin' => false])
        ->assertSessionHasErrors(['email' => 'Acme only lets you invite its own members to groups.']);

    $this->actingAs($inviter)
        ->post(route('group-invitations.store', $group), ['email' => 'acme@example.com', 'is_admin' => false])
        ->assertSessionHasNoErrors();

    Notification::assertSentOnDemandTimes(GroupInvitation::class, 1);
});

test('an administrator resends and revokes an invitation', function () {
    Notification::fake();
    [$group, $admin] = groupWithAdmin();
    $invitation = Invitation::factory()->for($group, 'invitable')->expired()->withToken('old')->create();

    $this->actingAs($admin)
        ->post(route('group-invitations.resend', [$group, $invitation]))
        ->assertRedirect(route('groups.show', $group));

    expect(Invitation::findByToken('old'))->toBeNull()
        ->and($invitation->fresh()->isOpen())->toBeTrue();
    Notification::assertSentOnDemandTimes(GroupInvitation::class, 1);

    $this->actingAs($admin)
        ->delete(route('group-invitations.destroy', [$group, $invitation]))
        ->assertRedirect(route('groups.show', $group));

    expect(Invitation::count())->toBe(0);
});

test('an administrator cannot touch another group\'s invitations', function () {
    [$group, $admin] = groupWithAdmin();
    $foreign = Invitation::factory()->for(Group::factory(), 'invitable')->create();
    $organisations = Invitation::factory()->create();

    $this->actingAs($admin)->post(route('group-invitations.resend', [$group, $foreign]))->assertNotFound();
    $this->actingAs($admin)->delete(route('group-invitations.destroy', [$group, $foreign]))->assertNotFound();
    $this->actingAs($admin)->delete(route('group-invitations.destroy', [$group, $organisations]))->assertNotFound();
});

test('group members can assign focus items to each other', function () {
    [$group, $admin] = groupWithAdmin();
    $member = addGroupMember($group);

    expect($admin->assignableUsers()->pluck('id')->all())->toContain($member->id);
});
