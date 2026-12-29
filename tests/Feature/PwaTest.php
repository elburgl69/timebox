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
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Give the application a public folder of its own, holding the given files (path => contents), so a test decides
 * what `npm run build` or the Vite dev server left behind. The folder is removed after the test.
 *
 * @param  array<string, string>  $files
 */
function publicFolder(array $files): string
{
    $folder = sys_get_temp_dir().'/timebox-public-'.uniqid();
    File::ensureDirectoryExists($folder);

    foreach ($files as $path => $contents) {
        File::ensureDirectoryExists(dirname("{$folder}/{$path}"));
        File::put("{$folder}/{$path}", $contents);
    }

    app()->usePublicPath($folder);

    return $folder;
}

/**
 * A Vite build manifest with the login page's entry points, as `npm run build` writes it.
 */
function viteManifestForLoginPage(): string
{
    return json_encode([
        'resources/js/app.ts' => ['file' => 'assets/app.js', 'src' => 'resources/js/app.ts', 'isEntry' => true],
        'resources/js/pages/auth/Login.vue' => ['file' => 'assets/Login.js', 'src' => 'resources/js/pages/auth/Login.vue', 'isEntry' => true],
    ], JSON_THROW_ON_ERROR);
}

afterEach(function () {
    if (isset($this->publicFolder)) {
        File::deleteDirectory($this->publicFolder);
    }
});

dataset('built PWA files', [
    'the service worker, so it can control every page' => ['/sw.js', 'build/sw.js', 'text/javascript; charset=utf-8'],
    'the web app manifest, next to the service worker that precaches it' => ['/manifest.webmanifest', 'build/manifest.webmanifest', 'application/manifest+json'],
]);

test('built PWA files are served from the site root', function (string $url, string $builtFile, string $contentType) {
    $this->publicFolder = publicFolder([$builtFile => 'built contents']);

    $response = $this->get($url);

    $response->assertOk()
        ->assertHeader('Content-Type', $contentType)
        ->assertCookieMissing(config('session.cookie'))
        ->assertCookieMissing('XSRF-TOKEN');
    expect($response->streamedContent())->toBe('built contents')
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache');
})->with('built PWA files');

test('nothing is served before the frontend has been built', function (string $url) {
    $this->publicFolder = publicFolder([]);

    $this->get($url)->assertNotFound();
})->with('built PWA files');

test('the offline page is shown to guests', function () {
    $this->get(route('offline'))
        ->assertOk()
        ->assertSee("You're offline")
        ->assertSee('Try again');
});

test('the offline page follows the chosen language', function () {
    $this->withUnencryptedCookie('locale', 'nl')
        ->get(route('offline'))
        ->assertOk()
        ->assertSee('Je bent offline');
});

test('the offline page shows nothing personal, also before mandatory two-factor authentication is set up', function () {
    ApplicationSetting::current()->update(['require_two_factor' => true]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('offline'))
        ->assertOk()
        ->assertSee("You're offline")
        ->assertDontSee($user->name)
        ->assertDontSee($user->email);
});

test('pages link the web app manifest and the tags for installed apps', function () {
    $this->publicFolder = publicFolder(['build/manifest.json' => viteManifestForLoginPage()]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
        ->assertSee('<meta name="theme-color" content="#ffffff">', false)
        ->assertSee('<meta name="apple-mobile-web-app-title" content="'.e(config('app.name')).'">', false)
        ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png">', false);
});

test('pages link no manifest while the Vite dev server runs, because development has no service worker', function () {
    $this->publicFolder = publicFolder(['hot' => 'http://localhost:5173']);

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('rel="manifest"', false);
});

test('every page says to the millisecond when its data was fetched, also when only part of it reloads, so a copy kept offline shows its age and a fresh answer from the same second is not taken for it', function () {
    $this->travelTo(Carbon::parse('2026-12-29 09:30:00.123'));

    $this->actingAs(User::factory()->create())
        ->get(route('calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('generatedAt', '2026-12-29T09:30:00.123+00:00')
            ->reloadOnly('appointments', fn (Assert $reload) => $reload->where('generatedAt', '2026-12-29T09:30:00.123+00:00')));
});
