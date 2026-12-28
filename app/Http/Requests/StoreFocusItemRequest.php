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
use App\Concerns\TimeboxItemTimeRules;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Creates a focus item from the calendar page's focus item dialog: for a block selected in the calendar
 * (starts_at and ends_at, which plan a time box for it), or for a time box that has no focus item yet.
 */
class StoreFocusItemRequest extends FormRequest
{
    use FocusItemValidationRules;
    use TimeboxItemTimeRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            ...$this->focusItemRules($user),
            ...$this->timeboxItemTimeRules(required: false),
            'timebox_item_id' => [
                'nullable',
                'integer',
                'prohibits:starts_at,ends_at',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (! $user->timeboxItems()->whereKey($value)->whereNull('focus_item_id')->exists()) {
                        $fail('validation.exists')->translate();
                    }
                },
            ],
        ];
    }
}
