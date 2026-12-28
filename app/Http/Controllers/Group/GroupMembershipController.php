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

namespace App\Http\Controllers\Group;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * A member leaves a group. The last administrator can't: they make someone else administrator
 * first, or delete the group.
 */
class GroupMembershipController extends Controller
{
    /**
     * Leave the group and go back to the list of groups. The last administrator gets a validation error instead.
     */
    public function destroy(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('view', $group);

        /** @var User $user */
        $user = $request->user();

        if ($group->isLastAdmin($user)) {
            throw ValidationException::withMessages(['group' => __('A group needs at least one administrator.')]);
        }

        $group->members()->detach($user->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You have left :group.', ['group' => $group->name])]);

        return to_route('groups.index');
    }
}
