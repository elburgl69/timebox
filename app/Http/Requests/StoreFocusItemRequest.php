<?php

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
