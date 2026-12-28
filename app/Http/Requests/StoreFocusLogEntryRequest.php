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
 * Adds an entry to a focus item's log from the Log tab of the focus item dialog (requirements 2.5 and 3.2).
 */
class StoreFocusLogEntryRequest extends FormRequest
{
    /**
     * Only the user the focus item is assigned to may log on it; checked before validation, so others get a 403.
     */
    public function authorize(): bool
    {
        /** @var FocusItem $focusItem */
        $focusItem = $this->route('focusItem');

        return $this->user()?->can('log', $focusItem) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'logged_at' => ['required', 'date_format:'.FocusItem::DUE_AT_FORMAT],
            'log' => ['required', 'string', 'max:65535'],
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
            'logged_at' => __('moment'),
            'log' => __('log entry'),
        ];
    }
}
