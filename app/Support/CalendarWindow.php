<?php

namespace App\Support;

use App\Models\UserSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The days a timebox calendar shows from a given date: a number of visible days, skipping hidden
 * weekdays. from() derives these from the user's settings ("Calaner Component" 1.1–1.4);
 * consecutive() shows every day, as the dashboard does.
 *
 * Weekdays are ISO numbers internally (1 = Monday, 7 = Sunday). The methods meant for the
 * frontend return FullCalendar's numbering (0 = Sunday, 6 = Saturday).
 */
final class CalendarWindow
{
    /** The most days the calendar shows (requirement 5.7). */
    public const int MAX_DAYS = 7;

    /** @var list<int> */
    private readonly array $hiddenIsoWeekdays;

    private readonly int $dayCount;

    /** @var non-empty-list<CarbonImmutable> */
    private readonly array $visibleDays;

    /**
     * @param  list<int>  $hiddenIsoWeekdays
     */
    private function __construct(CarbonImmutable $date, int $dayCount, array $hiddenIsoWeekdays)
    {
        // Hiding every weekday would leave nothing to show, so hide none instead.
        $this->hiddenIsoWeekdays = count(array_unique($hiddenIsoWeekdays)) >= 7 ? [] : $hiddenIsoWeekdays;
        $this->dayCount = max(1, min(self::MAX_DAYS, $dayCount));
        $this->visibleDays = $this->collectVisibleDays($date->startOfDay(), $this->dayCount, 1);
    }

    /**
     * The window from the user's settings: calendar_days visible days, starting at the given date
     * or at the first visible day after it.
     */
    public static function from(CarbonInterface $date, UserSetting $settings): self
    {
        return new self(CarbonImmutable::instance($date), $settings->calendar_days, self::hiddenIsoWeekdaysFor($settings));
    }

    /**
     * A window of the given number of consecutive days from the given date, hiding nothing.
     */
    public static function consecutive(CarbonInterface $date, int $dayCount): self
    {
        return new self(CarbonImmutable::instance($date), $dayCount, []);
    }

    /**
     * Convert ISO weekdays (1 = Monday, 7 = Sunday) to sorted FullCalendar weekdays (0 = Sunday).
     *
     * @param  array<int, int>  $isoWeekdays
     * @return list<int>
     */
    public static function toFullCalendarWeekdays(array $isoWeekdays): array
    {
        $weekdays = array_map(fn (int $isoWeekday): int => $isoWeekday % 7, $isoWeekdays);
        sort($weekdays);

        return array_values(array_unique($weekdays));
    }

    /**
     * The visible days, in order.
     *
     * @return non-empty-list<CarbonImmutable>
     */
    public function visibleDays(): array
    {
        return $this->visibleDays;
    }

    /**
     * The number of visible days.
     */
    public function dayCount(): int
    {
        return $this->dayCount;
    }

    /**
     * The first visible day.
     */
    public function start(): CarbonImmutable
    {
        return $this->visibleDays[0];
    }

    /**
     * The start of the day after the last visible day (exclusive end of the window).
     */
    public function end(): CarbonImmutable
    {
        return $this->visibleDays[array_key_last($this->visibleDays)]->addDay();
    }

    /**
     * The first day of the window of the same size before this one.
     */
    public function previousStart(): CarbonImmutable
    {
        $days = $this->collectVisibleDays($this->start()->subDay(), $this->dayCount, -1);

        return $days[array_key_last($days)];
    }

    /**
     * The first day of the window after this one.
     */
    public function nextStart(): CarbonImmutable
    {
        return $this->collectVisibleDays($this->end(), 1, 1)[0];
    }

    /**
     * The weekdays the calendar hides, in FullCalendar numbering.
     *
     * @return list<int>
     */
    public function hiddenDays(): array
    {
        return self::toFullCalendarWeekdays($this->hiddenIsoWeekdays);
    }

    /**
     * Weekends are hidden unless shown: then every day that is not a workday is hidden.
     *
     * @return list<int>
     */
    private static function hiddenIsoWeekdaysFor(UserSetting $settings): array
    {
        if ($settings->show_weekends) {
            return [];
        }

        return array_values(array_diff(range(1, 7), $settings->workdays));
    }

    /**
     * Walk from the given day in the given direction and collect the first visible days (at least one).
     *
     * @return non-empty-list<CarbonImmutable>
     */
    private function collectVisibleDays(CarbonImmutable $from, int $count, int $direction): array
    {
        $day = $this->firstVisibleDay($from, $direction);
        $days = [$day];

        while (count($days) < $count) {
            $day = $this->firstVisibleDay($day->addDays($direction), $direction);
            $days[] = $day;
        }

        return $days;
    }

    /**
     * The given day if it is visible, otherwise the nearest visible day in the given direction.
     */
    private function firstVisibleDay(CarbonImmutable $day, int $direction): CarbonImmutable
    {
        while (in_array($day->isoWeekday(), $this->hiddenIsoWeekdays, true)) {
            $day = $day->addDays($direction);
        }

        return $day;
    }
}
