<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTimeboxItemRequest;
use App\Http\Requests\UpdateTimeboxItemRequest;
use App\Models\TimeboxItem;
use App\Models\TodoItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Plans and moves time boxes in the user's calendar, from drag and drop on the dashboard.
 */
class TimeboxItemController extends Controller
{
    /**
     * Plan a time box for the to-do that was dropped on the calendar.
     */
    public function store(StoreTimeboxItemRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $todo = TodoItem::findOrFail($request->integer('todo_item_id'));
        $calendar = $user->timeboxCalendar ?? $user->timeboxCalendar()->create();

        $calendar->timeboxItems()->create([
            'todo_item_id' => $todo->id,
            'title' => $todo->title,
            'starts_at' => $request->date('starts_at'),
            'ends_at' => $request->date('ends_at'),
        ]);

        return back();
    }

    /**
     * Store a time box's new start and end after it was moved or resized.
     */
    public function update(UpdateTimeboxItemRequest $request, TimeboxItem $timeboxItem): RedirectResponse
    {
        Gate::authorize('update', $timeboxItem);

        $timeboxItem->update([
            'starts_at' => $request->date('starts_at'),
            'ends_at' => $request->date('ends_at'),
        ]);

        return back();
    }
}
