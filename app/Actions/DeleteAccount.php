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

namespace App\Actions;

use App\Models\FocusItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a user's account without taking other people's work with it. The database deletes the user's own focus
 * items, calendar, settings and memberships with the account.
 */
class DeleteAccount
{
    /**
     * Delete the user. First the focus items others delegated to them go back to their creators, as when they
     * decline them, and other people's focus items under the user's own ones move to the top level. Groups and
     * organisations the user is the only member of are deleted with their invitations; the request has made sure
     * the user isn't the last administrator of one with other members. The devices that got the user's alarms are
     * removed too: push subscriptions have no foreign key.
     */
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            FocusItem::query()
                ->where('user_id', $user->id)
                ->where('creating_user_id', '<>', $user->id)
                ->update(['user_id' => DB::raw('creating_user_id'), 'accepted_at' => null]);

            $ownIds = FocusItem::query()->where('creating_user_id', $user->id)->pluck('id');

            FocusItem::query()
                ->whereIn('parent_id', $ownIds)
                ->where('creating_user_id', '<>', $user->id)
                ->update(['parent_id' => null, 'position' => 0]);

            foreach ([...$user->groups()->get(), ...$user->organisations()->get()] as $team) {
                if ($team->members()->count() === 1) {
                    $team->invitations()->delete();
                    $team->delete();
                }
            }

            $user->pushSubscriptions()->delete();
            $user->delete();
        });
    }
}
