<?php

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
}
