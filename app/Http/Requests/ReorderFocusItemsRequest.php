<?php

namespace App\Http\Requests;

use App\Models\FocusItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The user's focus item list in its new order, after a focus item was dragged within it.
 */
class ReorderFocusItemsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => [
                'integer',
                'distinct',
                Rule::exists(FocusItem::class, 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }
}
