<?php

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
