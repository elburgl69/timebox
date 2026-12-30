<?php

/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\Group;
use App\Models\Organisation;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Deletes the user's account, after they typed their password.
 */
class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * With the right password: the last administrator of a group or organisation with other members can't delete
     * their account, because nobody could manage it any more (requirement 1.9). They are told which one.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var User $user */
                $user = $this->user();
                $group = $user->groups()->get()->first(
                    fn (Group $group): bool => $group->isLastAdmin($user) && $group->members()->count() > 1,
                );
                $organisation = $user->organisations()->get()->first(
                    fn (Organisation $organisation): bool => $organisation->isLastAdmin($user) && $organisation->members()->count() > 1,
                );

                if ($group !== null) {
                    $validator->errors()->add('account', __('You are the last administrator of the group :name. Make another member administrator first, or delete the group.', ['name' => $group->name]));
                } elseif ($organisation !== null) {
                    $validator->errors()->add('account', __('You are the last administrator of the organisation :name. Make another member administrator first.', ['name' => $organisation->name]));
                }
            },
        ];
    }
}
