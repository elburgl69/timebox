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
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** The environment variables the Docker images pass to the command. */
const ADMINISTRATOR_VARIABLES = ['TIMEBOX_ADMIN_EMAIL', 'TIMEBOX_ADMIN_NAME', 'TIMEBOX_ADMIN_PASSWORD', 'TIMEBOX_ADMIN_PASSWORD_FILE'];

afterEach(function () {
    foreach (ADMINISTRATOR_VARIABLES as $variable) {
        putenv($variable);
    }
});

test('it creates a verified application administrator who can log in', function () {
    $this->artisan('timebox:create-administrator', [
        '--email' => 'admin@example.com',
        '--name' => 'Ada Admin',
        '--password' => 'a-long-password',
    ])->assertSuccessful();

    $administrator = User::sole();

    expect($administrator->email)->toBe('admin@example.com')
        ->and($administrator->name)->toBe('Ada Admin')
        ->and($administrator->beheerder)->toBeTrue()
        ->and($administrator->email_verified_at)->not->toBeNull()
        ->and($administrator->timeboxCalendar)->not->toBeNull()
        ->and($administrator->settings)->not->toBeNull()
        ->and($administrator->subscriptions()->sole()->type)->toBe(SubscriptionType::Personal);

    $this->post(route('login.store'), ['email' => 'admin@example.com', 'password' => 'a-long-password']);

    $this->assertAuthenticatedAs($administrator);
});

test('it reads the administrator from the environment', function () {
    putenv('TIMEBOX_ADMIN_EMAIL=admin@example.com');
    putenv('TIMEBOX_ADMIN_PASSWORD=a-long-password');

    $this->artisan('timebox:create-administrator')->assertSuccessful();

    $administrator = User::sole();
    expect($administrator->name)->toBe('Administrator')
        ->and(Hash::check('a-long-password', $administrator->password))->toBeTrue();
});

test('it reads the password from a file, for Docker secrets', function () {
    $file = tempnam(sys_get_temp_dir(), 'password');
    file_put_contents($file, "a-secret-password\n");
    putenv('TIMEBOX_ADMIN_EMAIL=admin@example.com');
    putenv('TIMEBOX_ADMIN_PASSWORD=ignored-password');
    putenv("TIMEBOX_ADMIN_PASSWORD_FILE={$file}");

    $this->artisan('timebox:create-administrator')->assertSuccessful();

    expect(Hash::check('a-secret-password', User::sole()->password))->toBeTrue();
    unlink($file);
});

test('an existing user becomes an application administrator and keeps their password', function () {
    $user = User::factory()->create(['email' => 'admin@example.com', 'name' => 'Existing']);

    $this->artisan('timebox:create-administrator', ['--email' => 'admin@example.com', '--password' => 'another-password'])
        ->assertSuccessful();

    $user->refresh();
    expect(User::count())->toBe(1)
        ->and($user->beheerder)->toBeTrue()
        ->and($user->name)->toBe('Existing')
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

test('running it again changes nothing', function () {
    $options = ['--email' => 'admin@example.com', '--password' => 'a-long-password'];

    $this->artisan('timebox:create-administrator', $options)->assertSuccessful();
    $this->artisan('timebox:create-administrator', $options)->assertSuccessful();

    expect(User::count())->toBe(1);
});

test('it refuses invalid input without creating anyone', function (array $options) {
    $this->artisan('timebox:create-administrator', $options)->assertFailed();

    expect(User::count())->toBe(0);
})->with([
    'no email' => [['--password' => 'a-long-password']],
    'an invalid email' => [['--email' => 'not-an-email', '--password' => 'a-long-password']],
    'no password' => [['--email' => 'admin@example.com']],
    'a weak password' => [['--email' => 'admin@example.com', '--password' => 'short']],
]);
