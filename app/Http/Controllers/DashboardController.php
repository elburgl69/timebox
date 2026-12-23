<?php

namespace App\Http\Controllers;

use App\Enums\TodoStatus;
use App\Models\TimeboxItem;
use App\Models\TodoItem;
use App\Models\User;
use App\Models\UserSetting;
use App\Support\CalendarWindow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The dashboard: the user's timebox calendar, and their open to-dos to drag into it.
 */
class DashboardController extends Controller
{
    /** The wall-clock format the calendar exchanges times in (no time zone offset). */
    public const string DATETIME_FORMAT = 'Y-m-d\TH:i:s';

    /** The dashboard always shows this many consecutive days, weekends included. */
    public const int DAYS_SHOWN = 7;

    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $settings = $this->settingsFor($user);
        $window = CalendarWindow::consecutive(
            isset($validated['date']) ? Carbon::parse($validated['date']) : today(),
            self::DAYS_SHOWN,
        );

        return Inertia::render('Dashboard', [
            'calendar' => [
                'start' => $window->start()->toDateString(),
                'previousStart' => $window->previousStart()->toDateString(),
                'nextStart' => $window->nextStart()->toDateString(),
                'dayCount' => $window->dayCount(),
                'hiddenDays' => $window->hiddenDays(),
                'intervalMinutes' => $settings->calendar_interval_minutes,
                'newItemMinutes' => $settings->new_item_minutes,
                'workDayStartsAt' => $settings->work_day_starts_at,
                'workDayEndsAt' => $settings->work_day_ends_at,
                'workdays' => $settings->fullCalendarWorkdays(),
            ],
            'timeboxItems' => fn (): array => $user->timeboxItems()
                ->where('starts_at', '>=', $window->start())
                ->where('starts_at', '<', $window->end())
                ->orderBy('starts_at')
                ->get()
                ->map(fn (TimeboxItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'start' => $item->starts_at->format(self::DATETIME_FORMAT),
                    'end' => $item->ends_at->format(self::DATETIME_FORMAT),
                    'todoItemId' => $item->todo_item_id,
                ])
                ->all(),
            'todoItems' => fn (): array => $user->todoItems()
                ->where('status', '!=', TodoStatus::Closed)
                ->withCount('timeboxItems')
                ->orderByRaw('due_at is null')
                ->orderBy('due_at')
                ->orderBy('title')
                ->get()
                ->map(fn (TodoItem $todo): array => [
                    'id' => $todo->id,
                    'title' => $todo->title,
                    'dueAt' => $todo->due_at?->toDateString(),
                    'plannedCount' => (int) $todo->getAttribute('timebox_items_count'),
                ])
                ->all(),
        ]);
    }

    /**
     * The user's settings, created with the defaults if the user has none yet.
     */
    private function settingsFor(User $user): UserSetting
    {
        return $user->settings ?? $user->settings()->create()->refresh();
    }
}
