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
 * A group administrator invites someone: an email address that isn't a member and has no open
 * invitation to this group yet. An administrator in an organisation that keeps groups to its own
 * members (requirement 1.13) can only invite those members.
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
                } elseif (! $this->mayInvite($email)) {
                    $fail(__('Your organisation only lets you invite its own members to groups.'));
                }
            }],
            'is_admin' => ['required', 'boolean'],
        ];
    }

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
     * Whether the inviter's organisation, if they have one, lets them invite this address (requirement 1.13).
     */
    private function mayInvite(string $email): bool
    {
        /** @var User $inviter */
        $inviter = $this->user();
        $organisation = $inviter->organisation();

        if ($organisation === null || $organisation->members_can_invite_outsiders) {
            return true;
        }

        return $organisation->members()->where('email', $email)->exists();
    }
}
