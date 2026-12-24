<?php

namespace App\Http\Requests;

use App\Models\FocusItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ticks a focus item as finished in the focus item list, or unticks it.
 */
class UpdateFocusItemStatusRequest extends FormRequest
{
    /**
     * Only the creator and the assignee may change a focus item; checked before validation, so others get a 403.
     */
    public function authorize(): bool
    {
        /** @var FocusItem $focusItem */
        $focusItem = $this->route('focusItem');

        return $this->user()?->can('update', $focusItem) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'closed' => ['required', 'boolean'],
        ];
    }
}
