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
     * The user a focus item is delegated to accepts it while it waits for their answer (requirement 2.3).
     */
    public function accept(User $user, FocusItem $focusItem): bool
    {
        return $focusItem->user_id === $user->id && $focusItem->isPending();
    }

    /**
     * The user a focus item is delegated to may decline it, or give it back once accepted, which returns it to
     * its creator (requirement 2.4). Its creator has no one to give it back to.
     */
    public function decline(User $user, FocusItem $focusItem): bool
    {
        return $focusItem->user_id === $user->id && $focusItem->creating_user_id !== $user->id;
    }

    /**
     * Only the user who created a focus item may delete it; the user it is assigned to may not.
     */
    public function delete(User $user, FocusItem $focusItem): bool
    {
        return $focusItem->creating_user_id === $user->id;
    }
}
