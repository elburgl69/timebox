<?php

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
     */
    public function update(UpdateTimeboxItemRequest $request, TimeboxItem $timeboxItem): RedirectResponse
    {
        $timeboxItem->update($request->validated());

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
