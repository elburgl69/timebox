<?php

namespace App\Http\Requests;

use App\Concerns\TimeboxItemTimeRules;
use App\Enums\TodoStatus;
use App\Models\TodoItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Plans a time box for one of the user's open to-dos, dropped on the calendar.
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
            'todo_item_id' => [
                'required',
                'integer',
                Rule::exists(TodoItem::class, 'id')
                    ->where('user_id', $this->user()?->id)
                    ->whereNot('status', TodoStatus::Closed->value),
            ],
            ...$this->timeboxItemTimeRules(),
        ];
    }
}
