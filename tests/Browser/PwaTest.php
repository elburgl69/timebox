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

use App\Models\User;
use Illuminate\Support\Facades\File;

test('the app can be installed: pages link a web app manifest with a name, a start page and icons that load', function () {
    $page = visit('/login');

    $manifest = $page->script(<<<'JS'
        async () => {
            const manifest = await (await fetch(document.querySelector('link[rel=manifest]').href)).json();
            const icons = await Promise.all(manifest.icons.map(async (icon) => (await fetch(icon.src)).ok));

            return { ...manifest, iconsLoad: icons.every(Boolean) };
        }
        JS);

    expect($manifest)
        ->toMatchArray([
            'id' => '/',
            'name' => config('app.name'),
            'start_url' => '/calendar',
            'scope' => '/',
            'display' => 'standalone',
            'iconsLoad' => true,
        ])
        ->and(array_column($manifest['icons'], 'sizes'))->toContain('192x192', '512x512')
        ->and(array_column($manifest['icons'], 'purpose'))->toContain('maskable');

    $page->assertNoJavaScriptErrors();
});

test('after logging in, the service worker controls the app, with the build and the offline page precached', function () {
    $page = visit('/login');

    logInThroughTheForm($page, User::factory()->create());

    expect(waitUntil($page, 'navigator.serviceWorker.controller && new URL(navigator.serviceWorker.controller.scriptURL).pathname'))
        ->toBe('/sw.js');

    $precached = $page->script(<<<'JS'
        async () => {
            const paths = [];

            for (const name of await caches.keys()) {
                for (const request of await (await caches.open(name)).keys()) {
                    paths.push(new URL(request.url).pathname);
                }
            }

            return paths;
        }
        JS);

    expect($precached)->toContain('/offline', '/manifest.webmanifest')
        ->and(preg_grep('#^/build/assets/app-.+\.js$#', $precached))->not->toBeEmpty();

    $page->assertNoJavaScriptErrors();
});

test('without a network, a page shows the offline page instead of the browser\'s error', function () {
    $page = visit('/login');

    expect(waitUntil($page, 'navigator.serviceWorker.controller !== null'))->toBeTrue();

    $page->offline()
        ->refresh()
        ->assertSee("You're offline")
        ->assertSee('Try again')
        ->assertNoJavaScriptErrors();
});

test('a visit without a network says so, instead of nothing happening', function () {
    $page = visit('/login');

    logInThroughTheForm($page, User::factory()->create());

    $page->offline();
    $page->click('Groups');

    expect(waitUntil($page, "document.body.innerText.includes(\"You're offline. Check your connection and try again.\")"))->toBeTrue();

    $page->assertPathIs('/calendar')
        ->assertNoJavaScriptErrors();
});

test('a new version waits until the user chooses Reload, and then takes over', function () {
    $page = visit('/login');

    expect(waitUntil($page, 'navigator.serviceWorker.controller !== null'))->toBeTrue();

    // A deployment while the app is open: the service worker changes.
    $serviceWorker = File::get(public_path('build/sw.js'));
    File::append(public_path('build/sw.js'), "\n// A new version");

    try {
        $page->script('async () => (await navigator.serviceWorker.getRegistration()).update()');

        expect(waitUntil($page, "document.body.innerText.includes('A new version is available.')"))->toBeTrue();

        $page->script('() => { window.isTheSamePage = true; }');
        $page->click('Reload');

        expect(waitUntil($page, 'window.isTheSamePage === undefined'))->toBeTrue();

        $page->assertNoJavaScriptErrors();
    } finally {
        File::put(public_path('build/sw.js'), $serviceWorker);
    }
});

test('the calendar runs on a phone without JavaScript errors', function () {
    $page = visit('/login')->on()->mobile();

    logInThroughTheForm($page, User::factory()->create());

    $page->assertNoJavaScriptErrors();
});
