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

namespace App\Concerns;

use App\Models\Organisation;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

trait OrganisationInvitationRules
{
    /**
     * The rules for the email address of a new invitation to the organisation: someone who isn't a member of it
     * and has no open invitation to it yet, while it has a free seat (requirement 1.8). Being a member of
     * another organisation is fine: a user may belong to several.
     *
     * @return array<int, ValidationRule|Closure|string>
     */
    protected function organisationInvitationEmailRules(Organisation $organisation, string $noFreeSeatMessage): array
    {
        return ['required', 'string', 'email', 'max:255', function (string $attribute, mixed $value, Closure $fail) use ($organisation, $noFreeSeatMessage): void {
            $email = Str::lower((string) $value);

            if ($organisation->invitations()->open()->forEmail($email)->exists()) {
                $fail(__('This person has already been invited.'));
            } elseif ($organisation->members()->where('email', $email)->exists()) {
                $fail(__('This person is already a member of this organisation.'));
            } elseif (! $organisation->hasFreeSeat()) {
                $fail($noFreeSeatMessage);
            }
        }];
    }
}
