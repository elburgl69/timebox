<?php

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
