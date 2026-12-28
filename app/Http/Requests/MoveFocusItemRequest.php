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

namespace App\Http\Requests;

use App\Concerns\FocusItemValidationRules;
use App\Models\FocusItem;
use App\Models\User;
use App\Support\FocusItemTree;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Moves a focus item, with its sub items, in the focus item list: under a new parent, or to the top level of the
 * user's list (`parent_id` empty), placed behind the anchor `after_id`, or first when that is empty.
 */
class MoveFocusItemRequest extends FormRequest
{
    use FocusItemValidationRules;

    /**
     * Only the creator and the assignee may move a focus item; checked before validation, so others get a 403.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->focusItem()) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $focusItem = $this->focusItem();

        return [
            'parent_id' => $this->parentRules($user, $focusItem),
            'after_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($user, $focusItem): void {
                    $parentId = $this->input('parent_id');
                    $siblings = $parentId === null
                        ? FocusItemTree::for($user)->topLevelIds()
                        : FocusItem::query()->where('parent_id', $parentId)->pluck('id')->all();

                    if ((int) $value === $focusItem->id || ! in_array((int) $value, $siblings, true)) {
                        $fail(__('A focus item can only be placed next to another item at the same level.'));
                    }
                },
            ],
        ];
    }

    /**
     * The focus item being moved, from the address.
     */
    public function focusItem(): FocusItem
    {
        /** @var FocusItem */
        return $this->route('focusItem');
    }
}
