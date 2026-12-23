<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderFocusItemsRequest;
use App\Http\Requests\StoreFocusItemRequest;
use App\Http\Requests\UpdateFocusItemRequest;
use App\Models\FocusItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Creates and edits focus items from the calendar page's focus item dialog, and reorders the focus item list.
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
