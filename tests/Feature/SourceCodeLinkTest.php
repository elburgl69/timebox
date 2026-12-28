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
use Inertia\Testing\AssertableInertia as Assert;

test('every page gets the configured source code address, for the source code link the AGPL asks for', function () {
    config(['app.source_code_url' => 'https://example.com/timebox']);

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('sourceCodeUrl', 'https://example.com/timebox'));

    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('sourceCodeUrl', 'https://example.com/timebox'));
});

test('without a configured address there is no source code link', function () {
    config(['app.source_code_url' => null]);

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('sourceCodeUrl', null));
});
