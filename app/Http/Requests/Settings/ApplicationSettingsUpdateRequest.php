<?php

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
