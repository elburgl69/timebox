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
use App\Http\Requests\MoveFocusItemRequest;
use App\Http\Requests\StoreFocusItemRequest;
use App\Http\Requests\UpdateFocusItemRequest;
use App\Http\Requests\UpdateFocusItemStatusRequest;
use App\Models\FocusItem;
use App\Models\TimeboxItem;
use App\Models\User;
use App\Support\FocusItemTree;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Creates and edits focus items from the calendar page's focus item dialog, and ticks off, deletes and
 * moves them in the focus item tree.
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
     * Save a focus item; the time boxes planned for it take its new title. Given to someone else, it leaves the
     * previous assignee's calendar as it does when they decline it: their time boxes for it go, unless they
     * created it and so still have it.
     */
    public function update(UpdateFocusItemRequest $request, FocusItem $focusItem): RedirectResponse
    {
        DB::transaction(function () use ($request, $focusItem): void {
            $previousAssigneeId = $focusItem->user_id;
            $focusItem->update($request->validated());

            if ($focusItem->wasChanged('user_id') && $previousAssigneeId !== $focusItem->creating_user_id) {
                TimeboxItem::query()
                    ->where('focus_item_id', $focusItem->id)
                    ->whereRelation('timeboxCalendar', 'user_id', $previousAssigneeId)
                    ->delete();
            }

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
     * Move a focus item, with its sub items, under a new parent or to the top level of the user's list, behind
     * the anchor (or first), and number its new and old siblings from 1. Top-level order is the user's own, so
     * other users' lists keep theirs.
     */
    public function move(MoveFocusItemRequest $request, FocusItem $focusItem): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $parentId = $request->filled('parent_id') ? $request->integer('parent_id') : null;
        $afterId = $request->filled('after_id') ? $request->integer('after_id') : null;

        DB::transaction(function () use ($user, $focusItem, $parentId, $afterId): void {
            $oldParentId = $focusItem->parent_id;

            if ($parentId === null) {
                $topLevelIds = FocusItemTree::for($user)->topLevelIds();
                $ids = array_values(array_diff($topLevelIds, [$focusItem->id]));

                // An item already at the top level only changes place: one under a parent the user can't see
                // stays there, in its creator's tree.
                if (! in_array($focusItem->id, $topLevelIds, true)) {
                    $focusItem->update(['parent_id' => null]);
                }

                foreach (self::insertAfter($ids, $focusItem->id, $afterId) as $index => $id) {
                    $user->focusItemListPositions()->updateOrCreate(['focus_item_id' => $id], ['position' => $index + 1]);
                }
            } else {
                $ids = self::childIds($parentId, except: $focusItem->id);
                $focusItem->update(['parent_id' => $parentId]);
                self::number(self::insertAfter($ids, $focusItem->id, $afterId));
                $user->focusItemListPositions()->where('focus_item_id', $focusItem->id)->delete();
            }

            if ($oldParentId !== null && $oldParentId !== $focusItem->parent_id) {
                self::number(self::childIds($oldParentId));
            }
        });

        return back();
    }

    /**
     * The ids of the parent's sub items in their order.
     *
     * @return list<int>
     */
    private static function childIds(int $parentId, ?int $except = null): array
    {
        /** @var list<int> */
        return FocusItem::query()
            ->where('parent_id', $parentId)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    /**
     * The ids with the id inserted behind the anchor, or first without one.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private static function insertAfter(array $ids, int $id, ?int $afterId): array
    {
        $index = $afterId === null ? 0 : (int) array_search($afterId, $ids, true) + 1;
        array_splice($ids, $index, 0, [$id]);

        return $ids;
    }

    /**
     * Number sub items from 1 in the given order.
     *
     * @param  list<int>  $ids
     */
    private static function number(array $ids): void
    {
        foreach ($ids as $index => $id) {
            FocusItem::query()->whereKey($id)->update(['position' => $index + 1]);
        }
    }
}
