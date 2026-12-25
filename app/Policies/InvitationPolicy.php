<?php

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
