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

use App\Models\TimeboxItem;
use App\Models\User;

class TimeboxItemPolicy
{
    /**
     * A user may only change time boxes in their own calendar.
     */
    public function update(User $user, TimeboxItem $timeboxItem): bool
    {
        return $timeboxItem->timeboxCalendar->user_id === $user->id;
    }

    /**
     * A user may only delete time boxes in their own calendar.
     */
    public function delete(User $user, TimeboxItem $timeboxItem): bool
    {
        return $this->update($user, $timeboxItem);
    }

    /**
     * Determine whether the user can start and stop work on the time box: one in their own calendar, for a focus item
     * whose log they write.
     */
    public function work(User $user, TimeboxItem $timeboxItem): bool
    {
        return $this->update($user, $timeboxItem)
            && $timeboxItem->focusItem !== null
            && $user->can('log', $timeboxItem->focusItem);
    }
}
