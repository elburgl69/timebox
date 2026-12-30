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

namespace App\Concerns;

use App\Enums\FocusStatus;
use App\Models\FocusItem;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait FocusItemValidationRules
{
    /**
     * Get the validation rules for a focus item's fields (requirement 2.2), as the given user enters them.
     * A focus item can be assigned to the user or to a member of their groups and organisations, and can be
     * a sub item of a focus item the user created or is assigned, but never of itself or its own sub items.
     * An existing focus item keeps its assignee when saved, also one the user can no longer assign to, such as
     * someone who has left their group.
     *
     * @return array<string, array<int, ValidationRule|Closure|array<mixed>|string>>
     */
    protected function focusItemRules(User $user, ?FocusItem $focusItem = null): array
    {
        $assigneeIds = $user->assignableUsers()->pluck('id')->all();

        if ($focusItem !== null) {
            $assigneeIds[] = $focusItem->user_id;
        }

        return [
            'title' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date_format:'.FocusItem::DUE_AT_FORMAT],
            'status' => ['required', Rule::enum(FocusStatus::class)],
            'user_id' => ['required', 'integer', Rule::in($assigneeIds)],
            'parent_id' => $this->parentRules($user, $focusItem),
        ];
    }

    /**
     * Get the validation rules for a focus item's parent: a focus item the user created or is assigned, but
     * never the focus item itself or one of its own sub items. An existing focus item keeps its parent, also
     * one the user can't see: the user a sub item is delegated to doesn't see its creator's parent.
     *
     * @return array<int, Closure|string>
     */
    protected function parentRules(User $user, ?FocusItem $focusItem = null): array
    {
        return [
            'nullable',
            'integer',
            function (string $attribute, mixed $value, Closure $fail) use ($user, $focusItem): void {
                if ($focusItem !== null && (int) $value === $focusItem->parent_id) {
                    return;
                }

                $parent = FocusItem::query()
                    ->whereKey($value)
                    ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('creating_user_id', $user->id))
                    ->first();

                if ($parent === null) {
                    $fail('validation.exists')->translate();

                    return;
                }

                if ($focusItem !== null && $this->isOwnOrSubItem($parent, $focusItem)) {
                    $fail(__('A focus item cannot be a sub item of itself or of its own sub items.'));
                }
            },
        ];
    }

    /**
     * Whether the candidate parent is the focus item itself or one of its sub items, at any depth.
     */
    private function isOwnOrSubItem(FocusItem $candidate, FocusItem $focusItem): bool
    {
        $visited = [];

        for ($item = $candidate; $item !== null && ! in_array($item->id, $visited, true); $item = $item->parent) {
            if ($item->id === $focusItem->id) {
                return true;
            }

            $visited[] = $item->id;
        }

        return false;
    }
}
