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

use App\Concerns\OrganisationInvitationRules;
use App\Models\Organisation;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The application administrator invites an administrator to an organisation, for instance when the first
 * invitation expired: the same rules as an organisation administrator's invitations.
 */
class InviteOrganisationAdministratorRequest extends FormRequest
{
    use OrganisationInvitationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        $organisation = $this->organisation();

        return [
            'email' => $this->organisationInvitationEmailRules(
                $organisation,
                __('All seats of :organisation are taken.', ['organisation' => $organisation->name]),
            ),
        ];
    }

    /**
     * The organisation in the address.
     */
    public function organisation(): Organisation
    {
        /** @var Organisation */
        return $this->route('organisation');
    }

    /**
     * The invited email address, lowercased as invitations store it.
     */
    public function email(): string
    {
        return Str::lower($this->string('email')->toString());
    }
}
