<?php

namespace App\Http\Controllers;

use App\Enums\FocusStatus;
use App\Http\Requests\ReorderFocusItemsRequest;
use App\Http\Requests\StoreFocusItemRequest;
use App\Http\Requests\UpdateFocusItemRequest;
use App\Http\Requests\UpdateFocusItemStatusRequest;
use App\Models\FocusItem;
use App\Models\TimeboxItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Creates and edits focus items from the calendar page's focus item dialog, and ticks off, deletes and
 * reorders them in the focus item list.
 */
class FocusItemController extends Controller
{
    /**
     * Create a focus item, with a time box for the block selected in the calendar,
     * or linked to the time box it was opened from.
     */
    public function store(StoreFocusItemRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($request, $user): void {
            $focusItem = $user->createdFocusItems()->create($request->safe()->except(['starts_at', 'ends_at', 'timebox_item_id']));

            if ($request->filled('starts_at')) {
                $calendar = $user->timeboxCalendar ?? $user->timeboxCalendar()->create();

                $calendar->timeboxItems()->create([
                    'focus_item_id' => $focusItem->id,
                    'title' => $focusItem->title,
                    'starts_at' => $request->date('starts_at'),
                    'ends_at' => $request->date('ends_at'),
                ]);
            }

            if ($request->filled('timebox_item_id')) {
                $user->timeboxItems()
                    ->whereKey($request->integer('timebox_item_id'))
                    ->firstOrFail()
                    ->update(['focus_item_id' => $focusItem->id, 'title' => $focusItem->title]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Focus item created.')]);

        return back();
    }

    /**
     * Save a focus item; the time boxes planned for it take its new title.
     */
    public function update(UpdateFocusItemRequest $request, FocusItem $focusItem): RedirectResponse
    {
        DB::transaction(function () use ($request, $focusItem): void {
            $focusItem->update($request->validated());
            $focusItem->timeboxItems()->update(['title' => $focusItem->title]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Focus item saved.')]);

        return back();
    }

    /**
     * Tick a focus item as finished (closed), or untick it, which opens it again.
     */
    public function updateStatus(UpdateFocusItemStatusRequest $request, FocusItem $focusItem): RedirectResponse
    {
        $focusItem->update(['status' => $request->boolean('closed') ? FocusStatus::Closed : FocusStatus::Open]);

        return back();
    }

    /**
     * Delete a focus item with its sub items (the database cascades to them and their log entries),
     * and the time boxes planned for any of them, which would otherwise stay behind without one.
     */
    public function destroy(FocusItem $focusItem): RedirectResponse
    {
        Gate::authorize('delete', $focusItem);

        DB::transaction(function () use ($focusItem): void {
            $ids = $parentIds = [$focusItem->id];

            while ($parentIds !== []) {
                $parentIds = FocusItem::whereIn('parent_id', $parentIds)->pluck('id')->all();
                $ids = [...$ids, ...$parentIds];
            }

            TimeboxItem::whereIn('focus_item_id', $ids)->delete();
            $focusItem->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Focus item deleted.')]);

        return back();
    }

    /**
     * Number the user's focus items from 1 in the order of the list they dragged into shape.
     */
    public function reorder(ReorderFocusItemsRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var list<int> $ids */
        $ids = $request->validated('ids');

        DB::transaction(function () use ($user, $ids): void {
            foreach ($ids as $index => $id) {
                $user->focusItems()->whereKey($id)->update(['display_order' => $index + 1]);
            }
        });

        return back();
    }
}
