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

use App\Models\CalendarConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(fn () => configureMicrosoft());

/**
 * A Microsoft account as Socialite returns it after the user agreed.
 *
 * @param  array<string, mixed>  $attributes
 */
function microsoftAccount(array $attributes = []): SocialiteUser
{
    return SocialiteUser::fake([
        'id' => 'ms-account-1',
        'name' => 'Leo van Elburg',
        'email' => 'leo@outlook.example',
        'token' => 'access-token-1',
        'refreshToken' => 'refresh-token-1',
        'expiresIn' => 3600,
        'approvedScopes' => ['openid', 'profile', 'email', 'offline_access', 'User.Read', 'Calendars.ReadWrite'],
        ...$attributes,
    ]);
}

test('the calendars settings page shows whether an Outlook calendar is connected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar-connections.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Calendars')
            ->where('microsoft', ['configured' => true, 'connection' => null, 'adminConsentUrl' => null])
        );

    CalendarConnection::factory()->for($user)->create([
        'account_email' => 'leo@outlook.example',
        'account_name' => 'Leo',
        'needs_reconnect' => true,
    ]);

    // A fresh user: the first request cached it without a connection.
    $this->actingAs($user->fresh())
        ->get(route('calendar-connections.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('microsoft.connection.accountEmail', 'leo@outlook.example')
            ->where('microsoft.connection.accountName', 'Leo')
            ->where('microsoft.connection.needsReconnect', true)
        );
});

test('without a configured Microsoft app, Outlook calendars cannot be connected', function () {
    config(['services.microsoft.client_id' => null]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar-connections.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('microsoft.configured', false));

    $this->actingAs($user)->get(route('calendar-connections.redirect'))->assertNotFound();
});

test('connecting sends the user to Microsoft', function () {
    Socialite::fake('microsoft');

    $this->actingAs(User::factory()->create())
        ->get(route('calendar-connections.redirect'))
        ->assertRedirect('https://socialite.fake/microsoft/authorize');
});

test('the callback stores the connected account with its tokens encrypted', function () {
    Socialite::fake('microsoft', microsoftAccount());
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar-connections.callback'))
        ->assertRedirect(route('calendar-connections.edit'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Your Outlook calendar is connected.']);

    $connection = $user->calendarConnection()->sole();

    expect($connection->provider)->toBe('microsoft')
        ->and($connection->account_id)->toBe('ms-account-1')
        ->and($connection->account_email)->toBe('leo@outlook.example')
        ->and($connection->access_token)->toBe('access-token-1')
        ->and($connection->refresh_token)->toBe('refresh-token-1')
        ->and($connection->token_expires_at->diffInSeconds(now()->addHour(), true))->toBeLessThan(5)
        ->and(DB::table('calendar_connections')->value('access_token'))->not->toContain('access-token-1')
        ->and(DB::table('calendar_connections')->value('refresh_token'))->not->toContain('refresh-token-1');
});

test('connecting again replaces the tokens and clears the reconnect warning', function () {
    $user = User::factory()->create();
    CalendarConnection::factory()->for($user)->create(['needs_reconnect' => true]);
    Socialite::fake('microsoft', microsoftAccount(['token' => 'access-token-2']));

    $this->actingAs($user)->get(route('calendar-connections.callback'));

    $connection = $user->calendarConnection()->sole();

    expect($connection->access_token)->toBe('access-token-2')
        ->and($connection->needs_reconnect)->toBeFalse();
});

test('an account that did not grant calendar access is not connected', function () {
    Socialite::fake('microsoft', microsoftAccount(['approvedScopes' => ['openid', 'User.Read']]));
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar-connections.callback'))
        ->assertRedirect(route('calendar-connections.edit'))
        ->assertInertiaFlash('toast.type', 'error');

    expect($user->calendarConnection()->exists())->toBeFalse();
});

test('declining at Microsoft connects nothing', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar-connections.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('calendar-connections.edit'))
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', 'Connecting your Outlook calendar was cancelled.');

    expect($user->calendarConnection()->exists())->toBeFalse();
});

test('a user whose organisation has to allow Timebox first gets the link for its administrator', function (array $response) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar-connections.callback', $response))
        ->assertRedirect(route('calendar-connections.edit'));

    $this->actingAs($user)
        ->get(route('calendar-connections.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('microsoft.adminConsentUrl', 'https://login.microsoftonline.com/organizations/v2.0/adminconsent?'.http_build_query([
                'client_id' => 'client-id',
                'scope' => 'https://graph.microsoft.com/.default',
                'redirect_uri' => 'http://localhost/settings/calendars/microsoft/callback',
            ]))
        );
})->with([
    'admin approval needed' => [['error' => 'access_denied', 'error_description' => 'AADSTS90094: The grant requires admin permission.']],
    'admin approval can be requested' => [['error' => 'access_denied', 'error_description' => 'AADSTS90095: Admin consent is required for the permissions requested by this application.']],
    'consent required' => [['error' => 'consent_required', 'error_description' => 'AADSTS65001: The user or administrator has not consented to use the application.']],
]);

test('the admin consent link uses the configured tenant of a single-organisation app', function () {
    config(['services.microsoft.tenant' => 'contoso.onmicrosoft.com']);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('calendar-connections.callback', ['error' => 'consent_required']));

    $this->actingAs($user)
        ->get(route('calendar-connections.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('microsoft.adminConsentUrl', fn (string $url) => str_starts_with($url, 'https://login.microsoftonline.com/contoso.onmicrosoft.com/v2.0/adminconsent?'))
        );
});

test('the admin consent link goes away once the calendar is connected', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('calendar-connections.callback', ['error' => 'consent_required']));

    Socialite::fake('microsoft', microsoftAccount());
    $this->actingAs($user)->get(route('calendar-connections.callback', ['code' => 'code-1']));

    $this->actingAs($user->fresh())
        ->get(route('calendar-connections.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('microsoft.adminConsentUrl', null));
});

test('a user who declined, or asked the administrator for approval, is told to connect again later', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('calendar-connections.callback', ['error' => 'access_denied', 'error_description' => 'AADSTS65004: User declined to consent to access the app.']))
        ->assertRedirect(route('calendar-connections.edit'))
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', 'Your Outlook calendar was not connected. If you asked your administrator for approval, connect again once it has been given.');
});

test('an administrator who allowed Timebox for their organisation is told so', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('calendar-connections.callback', ['admin_consent' => 'True', 'tenant' => 'tenant-1']))
        ->assertRedirect(route('calendar-connections.edit'))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.message', 'Timebox is now allowed in your organisation: its users can connect their Outlook calendar.');

    expect($user->calendarConnection()->exists())->toBeFalse();
});

test('an administrator without a Timebox account is told so too', function () {
    $this->get(route('calendar-connections.callback', ['admin_consent' => 'True', 'tenant' => 'tenant-1']))
        ->assertRedirect(route('home'))
        ->assertInertiaFlash('toast.type', 'success');
});

test('an administrator who refused Timebox for their organisation is told so', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('calendar-connections.callback', ['admin_consent' => 'False', 'error' => 'access_denied']))
        ->assertRedirect(route('calendar-connections.edit'))
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', 'Timebox was not allowed in your organisation.');
});

test('a user can disconnect their Outlook calendar', function () {
    $user = User::factory()->create();
    CalendarConnection::factory()->for($user)->create();

    $this->actingAs($user)
        ->delete(route('calendar-connections.destroy'))
        ->assertRedirect(route('calendar-connections.edit'));

    expect(CalendarConnection::count())->toBe(0);
});

test('guests cannot connect calendars', function () {
    $this->get(route('calendar-connections.edit'))->assertRedirect(route('login'));
    $this->get(route('calendar-connections.callback'))->assertRedirect(route('login'));
});
