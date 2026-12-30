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

namespace App\Http\Controllers;

use App\Enums\FocusStatus;
use App\Models\CalendarConnection;
use App\Models\FocusItem;
use App\Models\TimeboxItem;
use App\Models\User;
use App\Models\UserSetting;
use App\Support\CalendarWindow;
use App\Support\FocusItemTree;
use App\Support\Microsoft\Appointment;
use App\Support\Microsoft\CalendarConnectionExpired;
use App\Support\Microsoft\OutlookCalendar;
use App\Support\Microsoft\OutlookCalendarException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The calendar page: the user's timebox calendar, and their open focus items to drag into it,
 * with what the focus item dialog needs to create and edit them.
 */
class CalendarController extends Controller
{
    /** The wall-clock format the calendar exchanges times in (no time zone offset). */
    public const string DATETIME_FORMAT = 'Y-m-d\TH:i:s';

    /**
     * Show the calendar from the requested day (`date`, `Y-m-d`; today in the user's time zone by default): the
     * time boxes of the user's number of days from there, the user's focus items as a tree, and what the focus item
     * dialog needs. The page shows as many of those days as fit the screen, and pages by that many itself. The
     * Outlook appointments follow as a deferred prop, so a slow Microsoft doesn't hold up the page.
     */
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'log' => ['sometimes', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $settings = $user->timeboxSettings();
        $window = CalendarWindow::from(
            isset($validated['date']) ? Carbon::parse($validated['date']) : $settings->today(),
            $settings,
        );

        return Inertia::render('Calendar', [
            'calendar' => [
                'start' => $window->start()->toDateString(),
                'dayCount' => $window->dayCount(),
                'intervalMinutes' => $settings->calendar_interval_minutes,
                'newItemMinutes' => $settings->new_item_minutes,
                'useAvailableTime' => $settings->use_available_time,
                'workDayStartsAt' => $settings->work_day_starts_at,
                'workDayEndsAt' => $settings->work_day_ends_at,
                'workdays' => $settings->fullCalendarWorkdays(),
            ],
            'timeboxItems' => fn (): array => $user->timeboxItems()
                ->with('focusItem.parent')
                ->where('starts_at', '>=', $window->start())
                ->where('starts_at', '<', $window->end())
                ->orderBy('starts_at')
                ->get()
                ->map(fn (TimeboxItem $item): array => self::timeboxItem($item, $user, $settings))
                ->all(),
            // The time box whose log the page opens: an alarm's notification links to it.
            'logTarget' => fn (): ?array => isset($validated['log']) ? self::logTarget($user, $settings, (int) $validated['log']) : null,
            // The user's assigned and created focus items as a tree. Closed ones stay, ticked, so they can be
            // unticked or deleted.
            'focusItems' => fn (): array => array_map(fn (array $row): array => [
                ...self::focusItemDetails($row['item']),
                'depth' => $row['depth'],
                'treeParentId' => $row['treeParentId'],
                'hasChildren' => $row['hasChildren'],
                'assigneeName' => $row['item']->user->name,
                'isAssignedToMe' => $row['item']->user_id === $user->id,
                'canEdit' => $user->can('update', $row['item']),
                'canDelete' => $user->can('delete', $row['item']),
                'isAwaitingAcceptance' => $row['item']->isPending(),
                'declinedByName' => $row['item']->declinedBy?->name,
                'canGiveBack' => $user->can('decline', $row['item']),
            ], FocusItemTree::for($user)->rows()),
            'assignees' => fn (): array => $user->assignableUsers()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $assignee): array => ['id' => $assignee->id, 'name' => $assignee->name])
                ->all(),
            'focusStatuses' => FocusStatus::options(),
            // Fetched from Outlook after the page shows, so a slow Microsoft doesn't hold up the calendar.
            'appointments' => Inertia::defer(fn (): array => self::appointments($user, $window, $settings->timezone), 'outlook'),
        ]);
    }

    /**
     * The user's Outlook appointments for the calendar's days, and whether Outlook is connected and working.
     *
     * @return array{enabled: bool, connected: bool, needsReconnect: bool, error: string|null, items: list<array<string, mixed>>}
     */
    private static function appointments(User $user, CalendarWindow $window, string $timezone): array
    {
        $status = ['enabled' => CalendarConnection::microsoftIsConfigured(), 'connected' => false, 'needsReconnect' => false, 'error' => null, 'items' => []];
        $connection = $user->calendarConnection;

        if (! $status['enabled'] || $connection === null) {
            return $status;
        }

        $status['connected'] = true;

        if ($connection->needs_reconnect) {
            return [...$status, 'needsReconnect' => true];
        }

        try {
            $appointments = OutlookCalendar::for($connection)->appointments(
                CarbonImmutable::parse($window->start()->toDateString(), $timezone),
                CarbonImmutable::parse($window->end()->toDateString(), $timezone),
                $timezone,
            );
        } catch (CalendarConnectionExpired) {
            return [...$status, 'needsReconnect' => true];
        } catch (OutlookCalendarException $exception) {
            return [...$status, 'error' => $exception->getMessage()];
        }

        return [...$status, 'items' => array_map(fn (Appointment $appointment): array => $appointment->toArray(), $appointments)];
    }

    /**
     * A time box as the calendar shows it, with whether the user can start work on it: one for a focus item whose log
     * they write (TimeboxItemPolicy::work; the calendar is theirs), from when until when as real moments, so the page
     * needn't be in the user's time zone. Load its focus item with its parent first.
     *
     * @return array<string, mixed>
     */
    private static function timeboxItem(TimeboxItem $item, User $user, UserSetting $settings): array
    {
        $canWork = $item->focusItem !== null && $user->can('log', $item->focusItem);

        return [
            'id' => $item->id,
            'title' => $item->title,
            'description' => $item->description,
            'start' => $item->starts_at->format(self::DATETIME_FORMAT),
            'end' => $item->ends_at->format(self::DATETIME_FORMAT),
            'focusItemId' => $item->focus_item_id,
            'focusItem' => $item->focusItem ? self::focusItemDetails($item->focusItem) : null,
            'canWork' => $canWork,
            'startableFrom' => $canWork ? $item->startableFrom($settings)->toIso8601String() : null,
            'startableUntil' => $canWork ? $item->endMoment($settings)->toIso8601String() : null,
            'startedAt' => $item->started_at?->toIso8601String(),
            'alarmAt' => $item->alarm_at?->toIso8601String(),
            'alarmSent' => $item->alarm_sent_at !== null,
        ];
    }

    /**
     * One of the user's time boxes for a focus item, whose log the page opens; null for anyone else's.
     *
     * @return array<string, mixed>|null
     */
    private static function logTarget(User $user, UserSetting $settings, int $timeboxItemId): ?array
    {
        $item = $user->timeboxItems()
            ->with('focusItem.parent')
            ->whereKey($timeboxItemId)
            ->whereNotNull('focus_item_id')
            ->first();

        return $item ? self::timeboxItem($item, $user, $settings) : null;
    }

    /**
     * A focus item as the focus item dialog edits it; load its parent first.
     *
     * @return array{id: int, title: string, description: string|null, status: string, parentId: int|null, parentTitle: string|null, userId: int, dueAt: string|null}
     */
    private static function focusItemDetails(FocusItem $focusItem): array
    {
        return [
            'id' => $focusItem->id,
            'title' => $focusItem->title,
            'description' => $focusItem->description,
            'status' => $focusItem->status->value,
            'parentId' => $focusItem->parent_id,
            'parentTitle' => $focusItem->parent?->title,
            'userId' => $focusItem->user_id,
            'dueAt' => $focusItem->due_at?->format(FocusItem::DUE_AT_FORMAT),
        ];
    }
}
