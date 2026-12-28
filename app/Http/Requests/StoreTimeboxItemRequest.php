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

use App\Concerns\TimeboxItemTimeRules;
use App\Enums\FocusStatus;
use App\Models\FocusItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Plans a time box for one of the user's open focus items, dropped on the calendar.
 */
class StoreTimeboxItemRequest extends FormRequest
{
    use TimeboxItemTimeRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'focus_item_id' => [
                'required',
                'integer',
                Rule::exists(FocusItem::class, 'id')
                    ->where('user_id', $this->user()?->id)
                    ->whereNot('status', FocusStatus::Closed->value),
            ],
            ...$this->timeboxItemTimeRules(),
        ];
    }
}
