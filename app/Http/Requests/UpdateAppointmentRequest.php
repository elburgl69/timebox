<?php

namespace App\Http\Requests;

use App\Concerns\TimeboxItemTimeRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Moves an Outlook appointment that was dragged or resized in the calendar. Graph event ids are long and
 * contain "/", "+" and "=", so the id comes in the body instead of the URL.
 */
class UpdateAppointmentRequest extends FormRequest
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
            'id' => ['required', 'string', 'max:512'],
            'last_modified' => ['required', 'string', 'max:64'],
            ...$this->timeboxItemTimeRules(),
        ];
    }
}
