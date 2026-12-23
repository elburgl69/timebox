<?php

namespace App\Support;

use App\Models\UserSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The days a timebox calendar shows from a given date: the user's number of days, consecutively and
 * weekends included ("Calaner Component" 1.1–1.4). Days that aren't work days are shown greyed out
 * by the calendar, not left out.
 */
final class CalendarWindow
{
    /** The most days the calendar shows (requirement 5.7). */
    public const int MAX_DAYS = 7;

    private readonly int $dayCount;

    /** @var non-empty-list<CarbonImmutable> */
    private readonly array $visibleDays;

    private function __construct(CarbonImmutable $start, int $dayCount)
    {
        $this->dayCount = max(1, min(self::MAX_DAYS, $dayCount));

        $days = [$start->startOfDay()];

        for ($offset = 1; $offset < $this->dayCount; $offset++) {
            $days[] = $days[0]->addDays($offset);
        }

        $this->visibleDays = $days;
    }

    /**
     * The window from the user's settings: calendar_days consecutive days from the given date.
     */
    public static function from(CarbonInterface $date, UserSetting $settings): self
    {
        return new self(CarbonImmutable::instance($date), $settings->calendar_days);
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
     * The days shown, in order.
     *
     * @return non-empty-list<CarbonImmutable>
     */
    public function visibleDays(): array
    {
        return $this->visibleDays;
    }

    /**
     * The number of days shown.
     */
    public function dayCount(): int
    {
        return $this->dayCount;
    }

    /**
     * The first day shown.
     */
    public function start(): CarbonImmutable
    {
        return $this->visibleDays[0];
    }

    /**
     * The start of the day after the last day shown (exclusive end of the window).
     */
    public function end(): CarbonImmutable
    {
        return $this->start()->addDays($this->dayCount);
    }

    /**
     * The first day of the window of the same size before this one.
     */
    public function previousStart(): CarbonImmutable
    {
        return $this->start()->subDays($this->dayCount);
    }

    /**
     * The first day of the window after this one.
     */
    public function nextStart(): CarbonImmutable
    {
        return $this->end();
    }
}
