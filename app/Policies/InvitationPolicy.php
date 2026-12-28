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

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Str;

class InvitationPolicy
{
    /**
     * Only the invited person, signed in with the invited email address, accepts or declines
     * an invitation, and only while it is open.
     */
    public function respond(User $user, Invitation $invitation): bool
    {
        return $invitation->isOpen() && Str::lower($user->email) === $invitation->email;
    }
}
