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

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    /**
     * Anyone on their own, and organisation members with the right, create groups (requirements 1.4 and 1.12).
     */
    public function create(User $user): bool
    {
        return $user->canCreateGroups();
    }

    /**
     * Members see the group and who is in it.
     */
    public function view(User $user, Group $group): bool
    {
        return $group->hasMember($user);
    }

    /**
     * The group's administrators rename and delete it, and manage its members and invitations.
     */
    public function manage(User $user, Group $group): bool
    {
        return $group->hasAdmin($user);
    }
}
