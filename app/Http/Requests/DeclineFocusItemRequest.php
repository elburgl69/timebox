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

use App\Models\FocusItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Declines a focus item delegated to the user, or gives one back they accepted (requirement 2.4), with an
 * optional reason for its log.
 */
class DeclineFocusItemRequest extends FormRequest
{
    /**
     * Only the user the focus item is delegated to may decline it; checked before validation, so others get a 403.
     */
    public function authorize(): bool
    {
        /** @var FocusItem $focusItem */
        $focusItem = $this->route('focusItem');

        return $this->user()?->can('decline', $focusItem) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:65000'],
        ];
    }

    /**
     * The field names in validation messages, in both languages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => __('reason'),
        ];
    }
}
