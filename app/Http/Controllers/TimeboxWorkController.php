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

use App\Models\FocusLogEntry;
use App\Models\TimeboxItem;
use App\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Starting and stopping work on a time box. Starting sets the alarm that reminds the user to update the focus item's
 * log (sent by `timebox:send-alarms`); both are written in the log.
 */
class TimeboxWorkController extends Controller
{
    /**
     * Start work on the time box and set its alarm.
     */
    public function start(Request $request, TimeboxItem $timeboxItem): RedirectResponse
    {
        Gate::authorize('work', $timeboxItem);

        /** @var User $user */
        $user = $request->user();
        $settings = $user->timeboxSettings();

        if ($timeboxItem->started_at !== null) {
            throw ValidationException::withMessages(['timebox' => __('Work on this time box has already started.')]);
        }

        if (! $timeboxItem->canBeStarted($settings)) {
            throw ValidationException::withMessages(['timebox' => __('A time box can be started from :minutes minutes before it begins until it ends.', [
                'minutes' => TimeboxItem::START_EARLY_MINUTES,
            ])]);
        }

        $alarmAt = $timeboxItem->alarmTime($settings);

        DB::transaction(function () use ($timeboxItem, $user, $alarmAt): void {
            $timeboxItem->update(['started_at' => now(), 'alarm_at' => $alarmAt, 'alarm_sent_at' => null]);

            self::log($timeboxItem, $user, __('Started working on this time box (:start–:end).', [
                'start' => $timeboxItem->starts_at->format('H:i'),
                'end' => $timeboxItem->ends_at->format('H:i'),
            ]));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Work started. The alarm goes at :time.', [
            'time' => $alarmAt->setTimezone($settings->timezone)->format('H:i'),
        ])]);

        return back();
    }

    /**
     * Stop work on the time box before its alarm, and cancel the alarm.
     */
    public function stop(Request $request, TimeboxItem $timeboxItem): RedirectResponse
    {
        Gate::authorize('work', $timeboxItem);

        /** @var User $user */
        $user = $request->user();

        if (! $timeboxItem->isRunning() || $timeboxItem->started_at === null) {
            throw ValidationException::withMessages(['timebox' => __('Work on this time box isn\'t running.')]);
        }

        $minutes = max(1, (int) $timeboxItem->started_at->diffInMinutes(now()));

        DB::transaction(function () use ($timeboxItem, $user, $minutes): void {
            $timeboxItem->update(['started_at' => null, 'alarm_at' => null]);

            self::log($timeboxItem, $user, __('Stopped working after :duration.', [
                'duration' => CarbonInterval::minutes($minutes)->cascade()->locale(app()->getLocale())->forHumans(),
            ]));
        });

        return back();
    }

    /**
     * Write an entry in the log of the time box's focus item, at the user's wall-clock time.
     */
    private static function log(TimeboxItem $timeboxItem, User $user, string $text): void
    {
        FocusLogEntry::create([
            'focus_item_id' => $timeboxItem->focus_item_id,
            'user_id' => $user->id,
            'logged_at' => now($user->timeboxSettings()->timezone)->format('Y-m-d H:i:s'),
            'log' => $text,
        ]);
    }
}
