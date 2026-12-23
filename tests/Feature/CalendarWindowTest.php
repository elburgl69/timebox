<?php

use App\Models\UserSetting;
use App\Support\CalendarWindow;
use Carbon\CarbonImmutable;

/**
 * Unsaved settings with the defaults (5 days, Monday to Friday, weekends hidden), with overrides.
 *
 * @param  array<string, mixed>  $overrides
 */
function calendarSettings(array $overrides = []): UserSetting
{
    return new UserSetting([
        'calendar_days' => 5,
        'workdays' => [1, 2, 3, 4, 5],
        'show_weekends' => false,
        ...$overrides,
    ]);
}

/**
 * @return list<string>
 */
function dates(CalendarWindow $window): array
{
    return array_map(fn (CarbonImmutable $day): string => $day->toDateString(), $window->visibleDays());
}

test('weekends are hidden, so five days from a Wednesday run to the next Tuesday', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-06'), calendarSettings());

    expect(dates($window))->toBe(['2027-01-06', '2027-01-07', '2027-01-08', '2027-01-11', '2027-01-12'])
        ->and($window->hiddenDays())->toBe([0, 6])
        ->and($window->start()->toDateString())->toBe('2027-01-06')
        ->and($window->end()->toDateString())->toBe('2027-01-13');
});

test('with weekends shown every day is visible', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-08'), calendarSettings([
        'show_weekends' => true,
        'calendar_days' => 3,
    ]));

    expect(dates($window))->toBe(['2027-01-08', '2027-01-09', '2027-01-10'])
        ->and($window->hiddenDays())->toBe([]);
});

test('days that are not workdays are hidden when weekends are not shown', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-04'), calendarSettings([
        'workdays' => [1, 3, 5],
        'calendar_days' => 3,
    ]));

    expect(dates($window))->toBe(['2027-01-04', '2027-01-06', '2027-01-08'])
        ->and($window->hiddenDays())->toBe([0, 2, 4, 6]);
});

test('a start on a hidden day moves forward to the first visible day', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-09'), calendarSettings());

    expect($window->start()->toDateString())->toBe('2027-01-11');
});

test('previous and next windows skip hidden days', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-06'), calendarSettings());

    expect($window->previousStart()->toDateString())->toBe('2026-12-30')
        ->and($window->nextStart()->toDateString())->toBe('2027-01-13');
});

test('the number of days is kept between 1 and 7', function (int $calendarDays, int $expectedCount) {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-04'), calendarSettings([
        'show_weekends' => true,
        'calendar_days' => $calendarDays,
    ]));

    expect($window->visibleDays())->toHaveCount($expectedCount);
})->with([
    'too many' => [10, 7],
    'none' => [0, 1],
]);

test('settings that would hide every day show every day instead', function () {
    $window = CalendarWindow::from(CarbonImmutable::parse('2027-01-09'), calendarSettings([
        'workdays' => [],
    ]));

    expect($window->hiddenDays())->toBe([])
        ->and($window->start()->toDateString())->toBe('2027-01-09');
});

test('a consecutive window shows every day, weekends included', function () {
    $window = CalendarWindow::consecutive(CarbonImmutable::parse('2027-01-06'), 7);

    expect(dates($window))->toBe([
        '2027-01-06', '2027-01-07', '2027-01-08', '2027-01-09', '2027-01-10', '2027-01-11', '2027-01-12',
    ])
        ->and($window->hiddenDays())->toBe([])
        ->and($window->dayCount())->toBe(7)
        ->and($window->end()->toDateString())->toBe('2027-01-13');
});

test('a consecutive window can start on a weekend', function () {
    $window = CalendarWindow::consecutive(CarbonImmutable::parse('2027-01-09'), 7);

    expect($window->start()->toDateString())->toBe('2027-01-09');
});

test('a consecutive window pages by its own length', function () {
    $window = CalendarWindow::consecutive(CarbonImmutable::parse('2027-01-06'), 7);

    expect($window->previousStart()->toDateString())->toBe('2026-12-30')
        ->and($window->nextStart()->toDateString())->toBe('2027-01-13');
});
