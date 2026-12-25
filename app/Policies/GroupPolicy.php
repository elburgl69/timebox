<?php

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
