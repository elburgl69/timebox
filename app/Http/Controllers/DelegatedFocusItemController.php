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

use App\Http\Requests\DeclineFocusItemRequest;
use App\Models\FocusItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Focus items delegated to the user, which they accept or decline (requirements 2.3 and 2.4) in the popup that
 * the header's badge opens, and give back later from the focus item list.
 */
class DelegatedFocusItemController extends Controller
{
    /**
     * The focus items waiting for the user's answer, oldest first, as JSON for the popup.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $focusItems = $user->pendingFocusItems()
            ->with(['parent:id,title', 'creator:id,name'])
            ->oldest()
            ->oldest('id')
            ->get()
            ->map(fn (FocusItem $focusItem): array => [
                'id' => $focusItem->id,
                'title' => $focusItem->title,
                'description' => $focusItem->description,
                'dueAt' => $focusItem->due_at?->format(FocusItem::DUE_AT_FORMAT),
                'parentTitle' => $focusItem->parent?->title,
                'creatorName' => $focusItem->creator->name,
            ]);

        return response()->json($focusItems);
    }

    /**
     * Accept a delegated focus item, which puts it in the user's focus item list.
     */
    public function accept(FocusItem $focusItem): RedirectResponse
    {
        Gate::authorize('accept', $focusItem);

        $focusItem->forceFill(['accepted_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Focus item accepted.')]);

        return back();
    }

    /**
     * Decline a delegated focus item, or give back one the user accepted: it returns to its creator, marked with
     * who declined it, with the reason in its log. The time boxes the user planned for it go; its creator's stay.
     */
    public function decline(DeclineFocusItemRequest $request, FocusItem $focusItem): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $wasAccepted = ! $focusItem->isPending();
        $reason = trim((string) $request->validated('reason'));

        DB::transaction(function () use ($user, $focusItem, $wasAccepted, $reason): void {
            $user->timeboxItems()->where('focus_item_id', $focusItem->id)->delete();
            $user->focusItemListPositions()->where('focus_item_id', $focusItem->id)->delete();

            $focusItem->logEntries()->create([
                'user_id' => $user->id,
                'logged_at' => now($user->timeboxSettings()->timezone)->format('Y-m-d H:i:s'),
                'log' => match (true) {
                    $wasAccepted && $reason !== '' => __('Gave this focus item back: :reason', ['reason' => $reason]),
                    $wasAccepted => __('Gave this focus item back.'),
                    $reason !== '' => __('Declined this focus item: :reason', ['reason' => $reason]),
                    default => __('Declined this focus item.'),
                },
            ]);

            $focusItem->forceFill([
                'user_id' => $focusItem->creating_user_id,
                'declined_by_id' => $user->id,
                'accepted_at' => null,
            ])->save();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $wasAccepted ? __('Focus item given back.') : __('Focus item declined.'),
        ]);

        return back();
    }
}
