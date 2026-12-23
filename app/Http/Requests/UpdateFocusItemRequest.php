<?php

namespace App\Http\Requests;

use App\Concerns\FocusItemValidationRules;
use App\Models\FocusItem;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Changes a focus item from the calendar page's focus item dialog.
 */
class UpdateFocusItemRequest extends FormRequest
{
    use FocusItemValidationRules;

    /**
     * Only the creator and the assignee may change a focus item; checked before validation, so others get a 403.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->focusItem()) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return $this->focusItemRules($user, $this->focusItem());
    }

    private function focusItem(): FocusItem
    {
        /** @var FocusItem */
        return $this->route('focusItem');
    }
}
