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

use App\Models\FocusItem;
use App\Models\FocusLogEntry;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use NotificationChannels\WebPush\PushSubscription;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

test('the last administrator of a group or organisation with other members cannot delete their account', function (Closure $makeTeam, string $message) {
    $user = User::factory()->create();
    $team = $makeTeam();
    $team->members()->attach([$user->id => ['is_admin' => true], User::factory()->create()->id => ['is_admin' => false]]);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['account' => str_replace(':name', $team->name, $message)])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull()
        ->and($team->members()->count())->toBe(2);
})->with([
    'group' => [fn () => Group::factory()->create(['name' => 'Book club']), 'You are the last administrator of the group :name. Make another member administrator first, or delete the group.'],
    'organisation' => [fn () => Organisation::factory()->create(['name' => 'Acme']), 'You are the last administrator of the organisation :name. Make another member administrator first.'],
]);

test('an administrator can delete their account when another member is administrator too', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create();
    $group->members()->attach([$user->id => ['is_admin' => true], User::factory()->create()->id => ['is_admin' => true]]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect($user->fresh())->toBeNull()
        ->and($group->fresh())->not->toBeNull();
});

test('a group or organisation the user is the only member of is deleted with their account, with its invitations', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $user->id]);
    $group->members()->attach($user->id, ['is_admin' => true]);
    $organisation = Organisation::factory()->create();
    $organisation->members()->attach($user->id, ['is_admin' => true]);
    Invitation::factory()->for($group, 'invitable')->create();
    Invitation::factory()->for($organisation, 'invitable')->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect($group->fresh())->toBeNull()
        ->and($organisation->fresh())->toBeNull()
        ->and(Invitation::count())->toBe(0);
});

test('deleting an account gives the focus items others delegated to it back to their creators, and keeps their sub items', function () {
    $user = User::factory()->create();
    $colleague = User::factory()->create();
    $delegated = FocusItem::factory()->accepted()->create(['creating_user_id' => $colleague->id, 'user_id' => $user->id]);
    $colleaguesSub = FocusItem::factory()->for($delegated, 'parent')->create(['creating_user_id' => $colleague->id]);
    $own = FocusItem::factory()->create(['creating_user_id' => $user->id]);
    $colleaguesUnderOwn = FocusItem::factory()->for($own, 'parent')->create(['creating_user_id' => $colleague->id]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect($delegated->fresh()?->user_id)->toBe($colleague->id)
        ->and($delegated->fresh()?->isPending())->toBeFalse()
        ->and($colleaguesSub->fresh()?->parent_id)->toBe($delegated->id)
        ->and($own->fresh())->toBeNull()
        ->and($colleaguesUnderOwn->fresh()?->parent_id)->toBeNull();
});

test('deleting an account removes the devices that got its alarms', function () {
    $user = User::factory()->create();
    $user->updatePushSubscription('https://push.example.com/send/device-1', 'key', 'auth');

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect(PushSubscription::count())->toBe(0);
});

test('the log entries a deleted account wrote on other people\'s focus items stay, by a deleted user', function () {
    $user = User::factory()->create();
    $colleague = User::factory()->create();
    $focusItem = FocusItem::factory()->accepted()->create(['creating_user_id' => $colleague->id, 'user_id' => $user->id]);
    $entry = FocusLogEntry::factory()->for($focusItem)->create(['user_id' => $user->id, 'log' => 'Drafted the first chapter']);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->actingAs($colleague)
        ->getJson(route('focus-log-entries.index', $focusItem))
        ->assertOk()
        ->assertJsonPath('entries.0.id', $entry->id)
        ->assertJsonPath('entries.0.log', 'Drafted the first chapter')
        ->assertJsonPath('entries.0.userName', 'Deleted user');
});

/**
 * The personal details from requirement 5.2, filled in.
 *
 * @return array<string, string>
 */
function personalDetails(): array
{
    return [
        'roepnaam' => 'Leo',
        'tussenvoegsel' => 'van',
        'naam' => 'Elburg',
        'adres' => 'Dorpsstraat 1',
        'postcode' => '1234 AB',
        'woonplaats' => 'Utrecht',
        'mobiel' => '+31612345678',
        'telefoon' => '0301234567',
        'land' => 'Nederland',
    ];
}

test('personal details can be saved on the profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            ...personalDetails(),
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->only(array_keys(personalDetails())))->toBe(personalDetails());
});

test('personal details can be cleared', function () {
    $user = User::factory()->create(personalDetails());

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            ...array_fill_keys(array_keys(personalDetails()), null),
        ])
        ->assertSessionHasNoErrors();

    expect(array_filter($user->refresh()->only(array_keys(personalDetails()))))->toBe([]);
});

test('personal details longer than the requirements allow are rejected', function (string $field, int $length) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            $field => str_repeat('a', $length),
        ])
        ->assertSessionHasErrors($field);
})->with([
    'postcode' => ['postcode', 8],
    'roepnaam' => ['roepnaam', 41],
    'tussenvoegsel' => ['tussenvoegsel', 26],
    'mobiel' => ['mobiel', 16],
    'telefoon' => ['telefoon', 16],
]);
