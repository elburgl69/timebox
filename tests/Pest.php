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
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Pest\Browser\Api\On;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Browser tests drive the production build in Chromium (pestphp/pest-plugin-browser); `composer test:browser` runs them.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->group('browser')
    ->beforeEach(function () {
        if (! is_file(public_path('build/sw.js'))) {
            $this->markTestSkipped('There is no production build: run `npm run build` first, or `composer test:browser`.');
        }

        // The service worker only exists in the production build, so use it also while the Vite dev server runs.
        Vite::useHotFile(storage_path('framework/testing/no-vite-dev-server'));
    })
    ->in('Browser');

// A service worker installing on a slow CI runner can take longer than the plugin's five seconds.
pest()->browser()->timeout(10000);

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Browser tests: evaluate a JavaScript expression in the page until it gives something truthy, for at most nine
 * seconds (within the browser plugin's limit for a script, ten seconds above), and return that, or null. Inertia's
 * visits and the service worker's start-up finish after the browser's own load events.
 */
function waitUntil(PendingAwaitablePage|On $page, string $expression): mixed
{
    return $page->script(<<<JS
        async () => {
            const deadline = Date.now() + 9000;

            while (Date.now() < deadline) {
                const value = await ({$expression});

                if (value) {
                    return value;
                }

                await new Promise((resolve) => setTimeout(resolve, 100));
            }

            return null;
        }
        JS);
}

/**
 * Browser tests: log in through the login page the browser shows, and wait for the calendar.
 */
function logInThroughTheForm(PendingAwaitablePage|On $page, User $user): void
{
    $page->fill('input[type=email]', $user->email)
        ->fill('input[type=password]', 'password')
        ->press('@login-button');

    expect(waitUntil($page, "location.pathname === '/calendar'"))->toBeTrue();
}

/**
 * Plan a time box from ten to eleven on the given day, for a new focus item of the user with the same title.
 * Without a day it is today in the user's time zone, the day the calendar opens on.
 */
function planTimebox(User $user, string $title, ?CarbonInterface $day = null): void
{
    $day ??= $user->timeboxSettings()->today();
    $focusItem = FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => $title]);

    TimeboxItem::factory()
        ->for(TimeboxCalendar::query()->firstOrCreate(['user_id' => $user->id]))
        ->create([
            'focus_item_id' => $focusItem->id,
            'title' => $title,
            'starts_at' => $day->copy()->setTime(10, 0),
            'ends_at' => $day->copy()->setTime(11, 0),
        ]);
}

/**
 * A JavaScript expression: whether the calendar shows the given text.
 */
function calendarShows(string $text): string
{
    return "document.querySelector('[data-test=calendar-body]')?.innerText.includes(".json_encode($text).')';
}

/**
 * Configure the Microsoft app, so the Outlook integration is switched on.
 */
function configureMicrosoft(): void
{
    config([
        'services.microsoft.client_id' => 'client-id',
        'services.microsoft.client_secret' => 'client-secret',
        'services.microsoft.redirect' => 'http://localhost/settings/calendars/microsoft/callback',
        'services.microsoft.tenant' => 'common',
    ]);
}

/**
 * An Outlook event as Microsoft Graph returns it (times in UTC), with the given fields replaced.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function outlookEvent(array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 'AAMkAD/event+1=',
        'subject' => 'Team meeting',
        'start' => ['dateTime' => '2027-01-06T08:00:00.0000000', 'timeZone' => 'UTC'],
        'end' => ['dateTime' => '2027-01-06T09:00:00.0000000', 'timeZone' => 'UTC'],
        'isAllDay' => false,
        'isCancelled' => false,
        'isOrganizer' => true,
        'showAs' => 'busy',
        'type' => 'singleInstance',
        'location' => ['displayName' => 'Room 1'],
        'organizer' => ['emailAddress' => ['name' => 'Leo', 'address' => 'leo@example.com']],
        'attendees' => [],
        'webLink' => 'https://outlook.office365.com/owa/?itemid=1',
        'lastModifiedDateTime' => '2027-01-01T10:00:00Z',
    ], $overrides);
}
