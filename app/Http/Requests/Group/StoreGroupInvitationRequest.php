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

namespace App\Http\Requests\Group;

use App\Models\Group;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * A group administrator invites someone: an email address that isn't a member and has no open invitation to this
 * group yet. An administrator who is in organisations invites people from outside one of them only if that
 * organisation lets them (requirement 1.13): otherwise only its own members.
 */
class StoreGroupInvitationRequest extends FormRequest
{
    /**
     * Only the group's administrators invite people to it.
     */
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return $user->can('manage', $this->group());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                $email = Str::lower((string) $value);
                $group = $this->group();

                if ($group->invitations()->open()->forEmail($email)->exists()) {
                    $fail(__('This person has already been invited.'));
                } elseif ($group->members()->where('email', $email)->exists()) {
                    $fail(__('This person is already a member of the group.'));
                } elseif (($organisation = $this->inviter()->organisationRefusingGroupInvitationOf($email)) !== null) {
                    $fail(__(':organisation only lets you invite its own members to groups.', ['organisation' => $organisation->name]));
                }
            }],
            'is_admin' => ['required', 'boolean'],
        ];
    }

    /**
     * The group in the address, which the invitation is for.
     */
    public function group(): Group
    {
        /** @var Group */
        return $this->route('group');
    }

    /**
     * The invited email address, lowercased as invitations store it.
     */
    public function email(): string
    {
        return Str::lower($this->string('email')->toString());
    }

    /**
     * The group administrator who invites.
     */
    private function inviter(): User
    {
        /** @var User */
        return $this->user();
    }
}
