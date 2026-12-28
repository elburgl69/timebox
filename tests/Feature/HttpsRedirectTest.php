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

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;

describe('with HTTPS forced', function () {
    beforeEach(function () {
        config(['app.force_https' => true]);
    });

    test('http requests are redirected permanently to https', function () {
        $this->get('http://localhost/login?next=dashboard')
            ->assertStatus(301)
            ->assertRedirect('https://localhost/login?next=dashboard');
    });

    test('non-GET http requests are redirected with their method kept', function () {
        $this->post('http://localhost/login', ['email' => 'a@example.com'])
            ->assertStatus(308)
            ->assertRedirect('https://localhost/login');
    });

    test('https responses tell browsers to keep using https', function () {
        $this->get('https://localhost/login')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    });

    test('requests forwarded as https by a trusted proxy are not redirected', function () {
        config(['app.trusted_proxies' => '*']);
        app()->getProvider(AppServiceProvider::class)->boot();

        $this->get('http://localhost/login', ['X-Forwarded-Proto' => 'https'])
            ->assertOk();
    });

    test('forwarded headers from untrusted proxies are ignored', function () {
        $this->get('http://localhost/login', ['X-Forwarded-Proto' => 'https'])
            ->assertStatus(301);
    });

    afterEach(function () {
        TrustProxies::flushState();
    });
});

test('http requests are served as-is when HTTPS is not forced', function () {
    config(['app.force_https' => false]);

    $this->get('http://localhost/login')
        ->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});
