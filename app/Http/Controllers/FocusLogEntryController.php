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

use App\Http\Requests\StoreFocusLogEntryRequest;
use App\Models\FocusItem;
use App\Models\FocusLogEntry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * A focus item's log (requirements 2.5, 3.1 and 3.2), for the Log tab of the focus item dialog. It answers with
 * JSON, so the tab loads its entries only when it is opened and the dialog stays open while logging.
 */
class FocusLogEntryController extends Controller
{
    /**
     * The focus item's log entries, newest first; whether the user may add to it; and the length of the user's
     * latest time box for the focus item that has started, for the default text of a new entry.
     */
    public function index(Request $request, FocusItem $focusItem): JsonResponse
    {
        Gate::authorize('viewLog', $focusItem);

        /** @var User $user */
        $user = $request->user();

        $entries = $focusItem->logEntries()
            ->reorder()
            ->latest('logged_at')
            ->latest('id')
            ->with('user:id,name')
            ->get()
            ->map(self::entry(...));

        return response()->json([
            'canLog' => $user->can('log', $focusItem),
            'plannedMinutes' => self::plannedMinutes($user, $focusItem),
            'entries' => $entries,
        ]);
    }

    /**
     * Add an entry to the focus item's log, written by the user.
     */
    public function store(StoreFocusLogEntryRequest $request, FocusItem $focusItem): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $entry = $focusItem->logEntries()->create([
            'user_id' => $user->id,
            'logged_at' => $request->date('logged_at', FocusItem::DUE_AT_FORMAT),
            'log' => $request->string('log')->toString(),
        ]);

        return response()->json(self::entry($entry->setRelation('user', $user)), 201);
    }

    /**
     * A log entry as the Log tab shows it.
     *
     * @return array{id: int, loggedAt: string, log: string, userName: string}
     */
    private static function entry(FocusLogEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'loggedAt' => $entry->logged_at->format(FocusItem::DUE_AT_FORMAT),
            'log' => $entry->log,
            'userName' => $entry->user->name ?? __('Deleted user'),
        ];
    }

    /**
     * The length in minutes of the user's latest time box for the focus item that has started, or null without
     * one. Time boxes hold wall-clock times, so "now" is taken in the user's time zone. When work on it was started,
     * the minutes worked since then, up to its end.
     */
    private static function plannedMinutes(User $user, FocusItem $focusItem): ?int
    {
        $settings = $user->timeboxSettings();
        $now = now($settings->timezone)->format('Y-m-d H:i:s');

        $timeboxItem = $user->timeboxItems()
            ->where('focus_item_id', $focusItem->id)
            ->where('starts_at', '<=', $now)
            ->latest('starts_at')
            ->first();

        if ($timeboxItem === null) {
            return null;
        }

        if ($timeboxItem->started_at !== null) {
            return max(1, (int) $timeboxItem->started_at->diffInMinutes(min(now(), $timeboxItem->endMoment($settings))));
        }

        return (int) $timeboxItem->starts_at->diffInMinutes($timeboxItem->ends_at);
    }
}
