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
     * Only the user who created a focus item may delete it; the user it is assigned to may not.
     */
    public function delete(User $user, FocusItem $focusItem): bool
    {
        return $focusItem->creating_user_id === $user->id;
    }
}
