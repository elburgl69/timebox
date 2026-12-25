<?php

namespace App\Policies;

use App\Models\Organisation;
use App\Models\User;

class OrganisationPolicy
{
    /**
     * Only the organisation's administrators manage its members, invitations and settings.
     */
    public function manageMembers(User $user, Organisation $organisation): bool
    {
        return $organisation->admins()->whereKey($user->id)->exists();
    }
}
