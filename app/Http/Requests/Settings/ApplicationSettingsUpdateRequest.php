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

namespace App\Http\Requests\Settings;

use App\Concerns\TimeboxSettingsValidationRules;
use App\Models\ApplicationSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ApplicationSettingsUpdateRequest extends FormRequest
{
    use TimeboxSettingsValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'require_two_factor' => ['required', 'boolean'],
            'registration_open' => ['required', 'boolean'],
            'invitation_valid_days' => ['required', 'integer', 'min:1', 'max:90'],
            'default_organisation_seat_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            ...$this->timeboxSettingsRules(ApplicationSetting::DEFAULTS_PREFIX),
        ];
    }

    /**
     * Get the custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->timeboxSettingsMessages(ApplicationSetting::DEFAULTS_PREFIX);
    }

    /**
     * The validated settings, ready to save.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return $this->normalizeTimeboxSettings($this->validated(), ApplicationSetting::DEFAULTS_PREFIX);
    }
}
