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
use App\Models\TimeboxItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Changes a time box: its times when moved or resized, or its title and description from the edit dialog.
 */
class UpdateTimeboxItemRequest extends FormRequest
{
    use TimeboxItemTimeRules;

    /**
     * Only the owner of the time box may change it; checked before validation, so others get a 403.
     */
    public function authorize(): bool
    {
        $timeboxItem = $this->route('timeboxItem');

        return $timeboxItem instanceof TimeboxItem && $this->user()?->can('update', $timeboxItem) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            ...$this->timeboxItemTimeRules(required: false),
        ];
    }
}
