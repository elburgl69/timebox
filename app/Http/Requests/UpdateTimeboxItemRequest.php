<?php

namespace App\Http\Requests;

use App\Concerns\TimeboxItemTimeRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Moves or resizes a time box: only its start and end change.
 */
class UpdateTimeboxItemRequest extends FormRequest
{
    use TimeboxItemTimeRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->timeboxItemTimeRules();
    }
}
