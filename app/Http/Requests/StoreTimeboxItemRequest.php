<?php

namespace App\Http\Requests;

use App\Concerns\TimeboxItemTimeRules;
use App\Enums\FocusStatus;
use App\Models\FocusItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Plans a time box for one of the user's open focus items, dropped on the calendar.
 */
class StoreTimeboxItemRequest extends FormRequest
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
            'focus_item_id' => [
                'required',
                'integer',
                Rule::exists(FocusItem::class, 'id')
                    ->where('user_id', $this->user()?->id)
                    ->whereNot('status', FocusStatus::Closed->value),
            ],
            ...$this->timeboxItemTimeRules(),
        ];
    }
}
