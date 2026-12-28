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

use App\Models\UserSetting;
use App\Support\CalendarWindow;
use Carbon\CarbonImmutable;

/**
 * Unsaved settings with the defaults (5 days, Monday to Friday), with overrides.
 *
 * @param  array<string, mixed>  $overrides
 */
function calendarSettings(array $overrides = []): UserSetting
{
    return new UserSetting([
        'calendar_days' => 5,
        'workdays' => [1, 2, 3, 4, 5],
        ...$overrides,
    ]);
}

/**
 * The days the window shows, as `Y-m-d` dates.
 *
 * @return list<string>
 */
function dates(CalendarWindow $window): array
{
    return array_map(fn (CarbonImmutable $day): string => $day->toDateString(), $window->visibleDays());
}

test('the window shows the number of days from the settings, weekends included', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-08'), calendarSettings());

    expect(dates($window))->toBe(['2027-01-08', '2027-01-09', '2027-01-10', '2027-01-11', '2027-01-12'])
        ->and($window->dayCount())->toBe(5)
        ->and($window->start()->toDateString())->toBe('2027-01-08')
        ->and($window->end()->toDateString())->toBe('2027-01-13');
});

test('a window can start on a day that is not a work day', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-09'), calendarSettings(['workdays' => [1, 3, 5]]));

    expect($window->start()->toDateString())->toBe('2027-01-09');
});

test('previous and next windows move by the number of days shown', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-06'), calendarSettings(['calendar_days' => 3]));

    expect($window->previousStart()->toDateString())->toBe('2027-01-03')
        ->and($window->nextStart()->toDateString())->toBe('2027-01-09');
});

test('the number of days is kept between 1 and 7', function (int $calendarDays, int $expectedCount) {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-04'), calendarSettings([
        'calendar_days' => $calendarDays,
    ]));

    expect($window->visibleDays())->toHaveCount($expectedCount);
})->with([
    'too many' => [10, 7],
    'none' => [0, 1],
]);
