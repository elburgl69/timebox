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

use App\Models\ApplicationSetting;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\OrganisationInvitation;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A valid new organisation, as the application administrator enters it.
 *
 * @return array<string, mixed>
 */
function newOrganisation(): array
{
    return ['name' => 'Acme', 'seat_limit' => 10, 'administrator_email' => 'chief@example.com'];
}

test('an application administrator sees every organisation with its seats and administrators', function () {
    ApplicationSetting::current()->update(['default_organisation_seat_limit' => 10]);
    $beta = Organisation::factory()->create(['name' => 'Beta', 'seat_limit' => 6]);
    $beta->members()->attach(User::factory()->create(['name' => 'Bram']), ['is_admin' => true]);
    $beta->members()->attach(User::factory()->create(['name' => 'Anna']), ['is_admin' => true]);
    $beta->members()->attach(User::factory()->create(['name' => 'Carla']));
    Invitation::factory()->for($beta, 'invitable')->create(['email' => 'chief@example.com', 'is_admin' => true]);
    Invitation::factory()->for($beta, 'invitable')->create(['email' => 'member@example.com']);
    Invitation::factory()->for($beta, 'invitable')->expired()->create(['email' => 'late@example.com', 'is_admin' => true]);
    Organisation::factory()->create(['name' => 'Alpha', 'seat_limit' => null]);

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('organisations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Organisations')
            ->where('defaultSeatLimit', 10)
            ->has('organisations', 2)
            ->where('organisations.0.name', 'Alpha')
            ->where('organisations.0.seatLimit', null)
            ->where('organisations.0.seatsUsed', 0)
            ->where('organisations.0.memberCount', 0)
            ->where('organisations.0.administrators', [])
            ->where('organisations.0.administratorInvitations', [])
            ->where('organisations.1.id', $beta->id)
            ->where('organisations.1.name', 'Beta')
            ->where('organisations.1.seatLimit', 6)
            ->where('organisations.1.seatsUsed', 5)
            ->where('organisations.1.memberCount', 3)
            ->where('organisations.1.administrators', ['Anna', 'Bram'])
            ->has('organisations.1.administratorInvitations', 1)
            ->where('organisations.1.administratorInvitations.0.email', 'chief@example.com')
            ->where('organisations.1.administratorInvitations.0.expiresAt', now()->addDays(7)->toDateString())
        );
});

test('only application administrators manage organisations', function (Closure $user) {
    Notification::fake();
    $organisation = Organisation::factory()->create(['name' => 'Acme']);
    $this->actingAs($user($organisation));

    $this->get(route('organisations.index'))->assertForbidden();
    $this->post(route('organisations.store'), [...newOrganisation(), 'name' => 'Beta'])->assertForbidden();
    $this->patch(route('organisations.update', $organisation), ['name' => 'Renamed', 'seat_limit' => null])->assertForbidden();
    $this->post(route('organisations.invite-administrator', $organisation), ['email' => 'chief@example.com'])->assertForbidden();

    expect(Organisation::sole()->name)->toBe('Acme')
        ->and(Invitation::exists())->toBeFalse();
    Notification::assertNothingSent();
})->with([
    'a user' => [fn () => User::factory()->create()],
    'an administrator of the organisation' => [function (Organisation $organisation) {
        $admin = User::factory()->create();
        $organisation->members()->attach($admin, ['is_admin' => true]);

        return $admin;
    }],
]);

test('guests are sent to the login page from the organisations page', function () {
    $this->get(route('organisations.index'))->assertRedirect(route('login'));
});

test('an application administrator creates an organisation and invites its first administrator', function (?int $seatLimit) {
    Notification::fake();
    $applicationAdmin = User::factory()->administrator()->create();

    $this->actingAs($applicationAdmin)
        ->post(route('organisations.store'), [...newOrganisation(), 'seat_limit' => $seatLimit, 'administrator_email' => 'Chief@Example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisations.index'));

    $organisation = Organisation::sole();
    $invitation = Invitation::sole();

    expect($organisation->name)->toBe('Acme')
        ->and($organisation->seat_limit)->toBe($seatLimit)
        ->and($organisation->members()->exists())->toBeFalse()
        ->and($invitation->invitable->is($organisation))->toBeTrue()
        ->and($invitation->email)->toBe('chief@example.com')
        ->and($invitation->is_admin)->toBeTrue()
        ->and($invitation->inviter->is($applicationAdmin))->toBeTrue();

    Notification::assertSentOnDemand(OrganisationInvitation::class, function (OrganisationInvitation $notification, array $channels, object $notifiable) use ($invitation) {
        return $notifiable->routes['mail'] === 'chief@example.com'
            && $invitation->token_hash === hash('sha256', $notification->token);
    });
})->with([
    'with a seat limit' => [10],
    'without a limit' => [null],
]);

test('a new organisation is refused when', function (array $input, string $field) {
    Notification::fake();

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('organisations.store'), [...newOrganisation(), ...$input])
        ->assertSessionHasErrors($field);

    expect(Organisation::exists())->toBeFalse();
    Notification::assertNothingSent();
})->with([
    'it has no name' => [['name' => ''], 'name'],
    'its name is too long' => [['name' => str_repeat('a', 256)], 'name'],
    'it has no seats' => [['seat_limit' => 0], 'seat_limit'],
    'the administrator has no email address' => [['administrator_email' => ''], 'administrator_email'],
    'the email address is not one' => [['administrator_email' => 'chief'], 'administrator_email'],
]);

test('an application administrator renames an organisation and changes its seat limit, also below the seats in use', function () {
    $organisation = Organisation::factory()->create(['name' => 'Acme', 'seat_limit' => 10]);
    $organisation->members()->attach(User::factory()->count(3)->create());

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('organisations.update', $organisation), ['name' => 'Acme Inc.', 'seat_limit' => 2])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisations.index'));

    $organisation->refresh();

    expect($organisation->name)->toBe('Acme Inc.')
        ->and($organisation->seat_limit)->toBe(2)
        ->and($organisation->members()->count())->toBe(3);
});

test('invalid changes to an organisation are refused', function (array $input, string $field) {
    $organisation = Organisation::factory()->create(['name' => 'Acme', 'seat_limit' => 10]);

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('organisations.update', $organisation), [...['name' => 'Acme', 'seat_limit' => 10], ...$input])
        ->assertSessionHasErrors($field);

    expect($organisation->fresh()->only('name', 'seat_limit'))->toBe(['name' => 'Acme', 'seat_limit' => 10]);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no seats' => [['seat_limit' => 0], 'seat_limit'],
]);

test('an application administrator invites another administrator to an organisation', function () {
    Notification::fake();
    $applicationAdmin = User::factory()->administrator()->create();
    $organisation = Organisation::factory()->create(['seat_limit' => 2]);
    $organisation->members()->attach(User::factory()->create());

    $this->actingAs($applicationAdmin)
        ->post(route('organisations.invite-administrator', $organisation), ['email' => 'chief@example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('organisations.index'));

    $invitation = Invitation::sole();

    expect($invitation->invitable->is($organisation))->toBeTrue()
        ->and($invitation->email)->toBe('chief@example.com')
        ->and($invitation->is_admin)->toBeTrue()
        ->and($invitation->inviter->is($applicationAdmin))->toBeTrue();

    Notification::assertSentOnDemand(OrganisationInvitation::class, function (OrganisationInvitation $notification, array $channels, object $notifiable) use ($invitation) {
        return $notifiable->routes['mail'] === 'chief@example.com'
            && $invitation->token_hash === hash('sha256', $notification->token);
    });
});

test('inviting an administrator is refused when', function (Closure $setUp, string $message) {
    Notification::fake();
    $organisation = Organisation::factory()->create(['name' => 'Acme', 'seat_limit' => 2]);
    $setUp($organisation);

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('organisations.invite-administrator', $organisation), ['email' => 'chief@example.com'])
        ->assertSessionHasErrors(['email' => $message]);

    Notification::assertNothingSent();
})->with([
    'the person was already invited' => [
        fn (Organisation $organisation) => Invitation::factory()->for($organisation, 'invitable')->create(['email' => 'chief@example.com']),
        'This person has already been invited.',
    ],
    'the person is already a member' => [
        fn (Organisation $organisation) => $organisation->members()->attach(User::factory()->create(['email' => 'chief@example.com'])),
        'This person is already a member of this organisation.',
    ],
    'all seats are taken' => [
        fn (Organisation $organisation) => $organisation->members()->attach(User::factory()->count(2)->create()),
        'All seats of Acme are taken.',
    ],
]);
