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

namespace App\Http\Controllers\Organisation;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * A member leaves their organisation; they keep their account. The last administrator can't (requirement 1.9).
 */
class OrganisationMembershipController extends Controller
{
    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $organisation = $user->organisation();

        abort_if($organisation === null, 404);

        if ($organisation->isLastAdmin($user)) {
            throw ValidationException::withMessages(['organisation' => __('An organisation needs at least one administrator.')]);
        }

        $organisation->members()->detach($user->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You have left :organisation.', ['organisation' => $organisation->name])]);

        return to_route('profile.edit');
    }
}
