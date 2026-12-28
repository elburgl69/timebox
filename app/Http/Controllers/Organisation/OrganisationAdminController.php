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

namespace App\Http\Controllers\Organisation;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Organisation;

/**
 * The base of the user admin controllers. They work on the organisation in the address, which the routes only
 * let its administrators reach (OrganisationPolicy::manageMembers), and only on that organisation's members and
 * invitations.
 */
abstract class OrganisationAdminController extends Controller
{
    /**
     * 404 unless the invitation is one of this organisation's.
     */
    protected function ensureInvitationOf(Organisation $organisation, Invitation $invitation): void
    {
        abort_unless($invitation->invitable_type === $organisation->getMorphClass() && $invitation->invitable_id === $organisation->id, 404);
    }
}
