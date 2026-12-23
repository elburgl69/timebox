<?php

namespace App\Http\Requests\Settings;

use App\Concerns\TimeboxSettingsValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TimeboxSettingsUpdateRequest extends FormRequest
{
    use TimeboxSettingsValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return $this->timeboxSettingsRules();
    }

    /**
     * Get the custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->timeboxSettingsMessages();
    }

    /**
     * The validated settings, ready to save.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return $this->normalizeTimeboxSettings($this->validated());
    }
}
