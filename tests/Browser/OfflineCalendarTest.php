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
use App\Support\CalendarWindow;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Pest\Browser\Api\On;
use Pest\Browser\Api\PendingAwaitablePage;

/**
 * Plan a time box from ten to eleven on the given day, for a new focus item of the user with the same title.
 */
function planTimebox(User $user, string $title, CarbonInterface $day): void
{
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
 * Wait until the service worker runs, then open the calendar once more, through the worker, which keeps the page and
 * its Outlook appointments (a deferred request) for offline use. The calendar the login led to came before the worker.
 */
function keepTheCalendarForOfflineUse(PendingAwaitablePage|On $page): void
{
    expect(waitUntil($page, 'navigator.serviceWorker.controller !== null'))->toBeTrue();

    $page->refresh();

    expect(waitUntil($page, <<<'JS'
        caches.open('timebox-calendar-v1')
            .then((cache) => cache.matchAll())
            .then((responses) =>
                responses.some((response) => response.headers.get('content-type')?.startsWith('text/html')) &&
                responses.some((response) => response.headers.get('x-inertia') === 'true'))
        JS))->toBeTrue();
}

test('offline, the calendar opened last still shows, marked as offline and without editing, until the network is back', function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    keepTheCalendarForOfflineUse($page);

    $page->offline()->refresh();

    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();

    $page->assertVisible('@offline-indicator')
        ->assertAriaAttribute('@focus-item-finished', 'disabled', 'true')
        ->assertAriaAttribute('@focus-item-new', 'disabled', 'true')
        ->assertDontSee('Check your connection');

    $page->online();

    expect(waitUntil($page, "document.querySelector('[data-test=offline-indicator]') === null"))->toBeTrue();

    $page->assertAttributeMissing('@focus-item-new', 'disabled')
        ->assertNoJavaScriptErrors();
});

test('days paged to before can be paged to again offline', function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());
    planTimebox($user, 'Annual plan', CalendarWindow::from(today(), $user->timeboxSettings())->nextStart());

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    keepTheCalendarForOfflineUse($page);

    $page->click('@calendar-next');
    expect(waitUntil($page, calendarShows('Annual plan')))->toBeTrue();
    $page->click('@calendar-previous');
    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();

    $page->offline();
    $page->click('@calendar-next');

    expect(waitUntil($page, calendarShows('Annual plan')))->toBeTrue();

    $page->assertDontSee('Check your connection')
        ->assertNoJavaScriptErrors();
});

test("when the server can't be reached, days kept from before show, marked as not up to date, until it answers again", function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());
    planTimebox($user, 'Annual plan', CalendarWindow::from(today(), $user->timeboxSettings())->nextStart());

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    expect(waitUntil($page, 'navigator.serviceWorker.controller !== null'))->toBeTrue();

    $page->click('@calendar-next');
    expect(waitUntil($page, calendarShows('Annual plan')))->toBeTrue();
    $page->click('@calendar-previous');
    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();

    // The device still has a network, but the server doesn't answer.
    $page->script("() => Object.defineProperty(Navigator.prototype, 'onLine', { configurable: true, get: () => true })");
    $page->offline();
    $page->click('@calendar-next');

    expect(waitUntil($page, calendarShows('Annual plan')))->toBeTrue();

    $page->assertSeeIn('@offline-indicator', 'Not up to date')
        ->assertAriaAttribute('@focus-item-new', 'disabled', 'true');

    $page->online();
    $page->click('@calendar-previous');

    expect(waitUntil($page, "document.querySelector('[data-test=offline-indicator]') === null"))->toBeTrue();

    $page->assertAttributeMissing('@focus-item-new', 'disabled')
        ->assertNoJavaScriptErrors();
});

test("offline, a focus item's log says it needs a connection, and loads when the network is back", function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());

    $page = visit('/login');
    logInThroughTheForm($page, $user);

    $page->offline();
    $page->click('@focus-item-menu')
        ->click('@focus-item-edit')
        ->click('@focus-item-tab-log');

    expect(waitUntil($page, "document.body.innerText.includes(\"This can't be loaded without a connection.\")"))->toBeTrue();

    $page->online();

    expect(waitUntil($page, "document.querySelector('[data-test=focus-log-form]') !== null"))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

test('logging out removes the calendar kept for offline use from the device', function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    keepTheCalendarForOfflineUse($page);

    $page->click('@sidebar-menu-button')->click('@logout-button');

    expect(waitUntil($page, "location.pathname !== '/calendar'"))->toBeTrue()
        ->and(waitUntil($page, "caches.has('timebox-calendar-v1').then((kept) => !kept)"))->toBeTrue();

    $page->offline()
        ->navigate('/calendar')
        ->assertSee("You're offline")
        ->assertDontSee('Quarterly report');
});

test("once the session has ended, the next person on the device can't read the calendar of the one before", function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    keepTheCalendarForOfflineUse($page);

    // The session ends without logging out, as when it expires, so the calendar now leads to the login page. The
    // browser plugin serves the app in this process, which keeps the session and the logged-in user between
    // requests, so end both here.
    session()->invalidate();
    Auth::forgetGuards();
    $page->refresh();

    expect(waitUntil($page, "location.pathname === '/login'"))->toBeTrue()
        ->and(waitUntil($page, "caches.has('timebox-calendar-v1').then((kept) => !kept)"))->toBeTrue();

    $page->offline()
        ->navigate('/calendar')
        ->assertSee("You're offline")
        ->assertDontSee('Quarterly report');
});

test('back in the foreground after five minutes or more, the calendar fetches its days again', function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());

    $page = visit('/login');
    logInThroughTheForm($page, $user);

    // The app goes to the background, and meanwhile a time box is planned elsewhere.
    $page->script(<<<'JS'
        () => {
            Object.defineProperty(document, 'hidden', { configurable: true, get: () => true });
            document.dispatchEvent(new Event('visibilitychange'));
        }
        JS);
    planTimebox($user, 'Team retrospective', today());

    // Six minutes later the app comes back.
    $page->script(<<<'JS'
        () => {
            const now = Date.now.bind(Date);
            Date.now = () => now() + 6 * 60 * 1000;
            Object.defineProperty(document, 'hidden', { configurable: true, get: () => false });
            document.dispatchEvent(new Event('visibilitychange'));
        }
        JS);

    expect(waitUntil($page, calendarShows('Team retrospective')))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});
