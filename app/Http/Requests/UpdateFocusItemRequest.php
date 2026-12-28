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
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Changes a focus item from the calendar page's focus item dialog.
 */
class UpdateFocusItemRequest extends FormRequest
{
    use FocusItemValidationRules;

    /**
     * Only the creator and the assignee may change a focus item; checked before validation, so others get a 403.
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

        return $this->focusItemRules($user, $this->focusItem());
    }

    /**
     * The focus item being edited, from the address.
     */
    private function focusItem(): FocusItem
    {
        /** @var FocusItem */
        return $this->route('focusItem');
    }
}
