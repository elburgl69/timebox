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
use App\Models\User;
use App\Models\UserSetting;

/**
 * A JavaScript expression: whether the calendar shows this many days.
 */
function daysShownAre(int $count): string
{
    return "document.querySelectorAll('[data-test=calendar-day]').length === {$count}";
}

/**
 * A JavaScript expression: whether the drawer with the month calendar and the focus items is on the screen.
 */
function drawerIsOpen(): string
{
    return "document.querySelector('.q-drawer').getBoundingClientRect().right > 0";
}

test('a phone shows one day, a tablet three, and a computer the days the user chose', function (string $device, int $days) {
    $page = visit('/login')->on()->{$device}();
    logInThroughTheForm($page, User::factory()->create());

    expect(waitUntil($page, daysShownAre($days)))->toBeTrue();
})->with([
    'a phone' => ['iPhone15', 1],
    'a tablet' => ['iPadMini', 3],
    'a computer' => ['desktop', 5],
]);

test('the calendar never shows more days than the user chose, and a computer shows all of them', function (string $device, int $chosen, int $days) {
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create(['calendar_days' => $chosen]);

    $page = visit('/login')->on()->{$device}();
    logInThroughTheForm($page, $user);

    expect(waitUntil($page, daysShownAre($days)))->toBeTrue();
})->with([
    'seven on a computer' => ['desktop', 7, 7],
    'two on a tablet' => ['iPadMini', 2, 2],
]);

test('on a phone, next and previous move one day, and the month calendar marks the day shown', function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());
    planTimebox($user, 'Annual plan', today()->addDay());

    $page = visit('/login')->on()->iPhone15();
    logInThroughTheForm($page, $user);

    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();
    $page->assertScript(calendarShows('Annual plan'), false)
        ->assertScript("document.querySelectorAll('[data-test=drawer-date] .q-date__event').length", 1);

    $page->click('@calendar-next');

    expect(waitUntil($page, calendarShows('Annual plan')))->toBeTrue();
    $page->assertScript(calendarShows('Quarterly report'), false);

    $page->click('@calendar-previous');

    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

test('a window made as narrow as a phone shows one day at once', function () {
    $page = visit('/login');
    logInThroughTheForm($page, User::factory()->create());

    expect(waitUntil($page, daysShownAre(5)))->toBeTrue();

    $page->resize(390, 844);

    expect(waitUntil($page, daysShownAre(1)))->toBeTrue();
});

test('the calendar fills the window without the page scrolling', function (string $device) {
    $page = visit('/login')->on()->{$device}();
    logInThroughTheForm($page, User::factory()->create());

    expect(waitUntil($page, "document.querySelector('[data-test=calendar-title]')?.innerText.trim().length > 0"))->toBeTrue();

    $page->assertScript(<<<'JS'
        (() => {
            const padding = parseFloat(getComputedStyle(document.querySelector('.q-page')).paddingBottom);
            const bottom = document.querySelector('[data-test=calendar-main]').getBoundingClientRect().bottom;

            return document.scrollingElement.scrollHeight <= window.innerHeight
                && Math.abs(window.innerHeight - padding - bottom) <= 1;
        })()
        JS);
})->with([
    'on a computer' => ['desktop'],
    'on a phone' => ['iPhone15'],
]);

test('on a tablet, the drawer steps aside for a focus item dragged out of it, which is then planned in the calendar', function () {
    $user = User::factory()->create();
    FocusItem::factory()->create(['creating_user_id' => $user->id, 'title' => 'Quarterly report']);

    $page = visit('/login')->on()->iPadMini();
    logInThroughTheForm($page, $user);

    $page->click('@drawer-toggle');
    expect(waitUntil($page, drawerIsOpen()))->toBeTrue();

    // In steps, as a finger moves: the drawer steps aside when the item leaves it, and the next steps reach the
    // calendar. Forced, because Playwright's own checks see the drawer's backdrop over the calendar at the start.
    $page->page()->locator('[data-test=focus-draggable]')
        ->dragTo($page->page()->locator('[data-test=calendar-body]'), ['force' => true, 'steps' => 20]);

    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue()
        ->and(waitUntil($page, '!('.drawerIsOpen().')'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

test('on a touch screen, tapping a time box opens its focus item', function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());

    $page = visit('/login')->on()->mobile();
    logInThroughTheForm($page, $user);
    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();

    $page->page()->locator('[data-timebox-item-id]')->tap();

    expect(waitUntil($page, "document.querySelector('[data-test=focus-item-dialog]') !== null"))->toBeTrue();
});

test('with a mouse, a single click on a time box does nothing and a double click opens its focus item', function () {
    $user = User::factory()->create();
    planTimebox($user, 'Quarterly report', today());

    $page = visit('/login');
    logInThroughTheForm($page, $user);
    expect(waitUntil($page, calendarShows('Quarterly report')))->toBeTrue();

    $page->page()->locator('[data-timebox-item-id]')->click();
    $page->wait(0.5);
    $page->assertNotPresent('@focus-item-dialog');

    $page->page()->locator('[data-timebox-item-id]')->dblclick();

    expect(waitUntil($page, "document.querySelector('[data-test=focus-item-dialog]') !== null"))->toBeTrue();
});

test('on a phone, the focus item dialog fills the screen', function () {
    $page = visit('/login')->on()->iPhone15();
    logInThroughTheForm($page, User::factory()->create());

    $page->click('@drawer-toggle')->click('@focus-item-new');

    expect(waitUntil($page, "document.querySelector('[data-test=focus-item-dialog] .q-dialog__inner--maximized') !== null"))->toBeTrue();
});

test('on a phone, the settings menu shows as tabs above the page', function () {
    $page = visit('/login')->on()->iPhone15();
    logInThroughTheForm($page, User::factory()->create());

    $page->navigate('/settings/profile')
        ->assertVisible('@section-tabs')
        ->assertNotPresent('@section-menu');
});

test('on a phone, the language is chosen in the user menu, which leaves the header room', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $page = visit('/login')->on()->iPhone15();
    logInThroughTheForm($page, $user);

    $page->assertNotPresent('@locale-switcher')
        ->click('@sidebar-menu-button')
        ->click('@locale-option-nl');

    expect(waitUntil($page, "document.querySelector('[data-test=calendar-today]')?.textContent.includes('Vandaag')"))->toBeTrue()
        ->and($user->fresh()->locale)->toBe('nl');
});
