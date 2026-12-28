<?php

namespace App\Policies;

use App\Models\FocusItem;
use App\Models\User;

class FocusItemPolicy
{
    /**
     * The user who created a focus item, and the user it is assigned to, may change it.
     */
    public function update(User $user, FocusItem $focusItem): bool
    {
        return $focusItem->creating_user_id === $user->id || $focusItem->user_id === $user->id;
    }

    /**
     * The log of a focus item can be read by its creator, also once they delegated it, and by the user it is
     * assigned to.
     */
    public function viewLog(User $user, FocusItem $focusItem): bool
    {
        return $this->update($user, $focusItem);
    }

    /**
     * Only the user a focus item is assigned to, who does the work, writes in its log (requirement 2.5).
     */
    public function log(User $user, FocusItem $focusItem): bool
    {
        return $focusItem->user_id === $user->id;
    }

    /**
     * Only the user who created a focus item may delete it; the user it is assigned to may not.
     */
    public function delete(User $user, FocusItem $focusItem): bool
    {
        return $focusItem->creating_user_id === $user->id;
    }
}
