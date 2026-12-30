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

use App\Http\Requests\StoreTimeboxItemRequest;
use App\Http\Requests\UpdateTimeboxItemRequest;
use App\Models\FocusItem;
use App\Models\TimeboxItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Plans, moves, edits and deletes time boxes in the user's calendar, from the calendar page.
 */
class TimeboxItemController extends Controller
{
    /**
     * Plan a time box for the focus item that was dropped on the calendar.
     */
    public function store(StoreTimeboxItemRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $focusItem = FocusItem::findOrFail($request->integer('focus_item_id'));
        $calendar = $user->timeboxCalendar ?? $user->timeboxCalendar()->create();

        $calendar->timeboxItems()->create([
            'focus_item_id' => $focusItem->id,
            'title' => $focusItem->title,
            'starts_at' => $request->date('starts_at'),
            'ends_at' => $request->date('ends_at'),
        ]);

        return back();
    }

    /**
     * Store a time box's new times after it was moved or resized, or its title and description
     * from the edit dialog. Only edits from the dialog get a toast; drags show their own result.
     * The alarm of work in progress moves with the time box's end.
     */
    public function update(UpdateTimeboxItemRequest $request, TimeboxItem $timeboxItem): RedirectResponse
    {
        $timeboxItem->fill($request->validated());

        if ($timeboxItem->isDirty('ends_at') && $timeboxItem->isRunning()) {
            /** @var User $user */
            $user = $request->user();
            $timeboxItem->alarm_at = $timeboxItem->alarmTime($user->timeboxSettings());
        }

        $timeboxItem->save();

        if ($request->has('title')) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Time box updated.')]);
        }

        return back();
    }

    /**
     * Delete a time box; the focus item it was planned for stays.
     */
    public function destroy(TimeboxItem $timeboxItem): RedirectResponse
    {
        Gate::authorize('delete', $timeboxItem);

        $timeboxItem->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Time box deleted.')]);

        return back();
    }
}
