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
 * A group administrator makes members administrator or removes them. A group always keeps an administrator.
 */
class GroupMemberController extends Controller
{
    /**
     * Make a member administrator, or not.
     */
    public function update(Request $request, Group $group, User $user): RedirectResponse
    {
        Gate::authorize('manage', $group);
        abort_unless($group->hasMember($user), 404);

        $validated = $request->validate(['is_admin' => ['required', 'boolean']]);

        if (! $validated['is_admin'] && $group->isLastAdmin($user)) {
            throw ValidationException::withMessages(['is_admin' => __('A group needs at least one administrator.')]);
        }

        $group->members()->updateExistingPivot($user->id, ['is_admin' => $validated['is_admin']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been updated.', ['name' => $user->name])]);

        return to_route('groups.show', $group);
    }

    /**
     * Remove a member from the group. Their account and focus items stay.
     */
    public function destroy(Request $request, Group $group, User $user): RedirectResponse
    {
        Gate::authorize('manage', $group);
        abort_unless($group->hasMember($user), 404);

        if ($group->isLastAdmin($user)) {
            throw ValidationException::withMessages(['user' => __('A group needs at least one administrator.')]);
        }

        $group->members()->detach($user->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been removed from :group.', ['name' => $user->name, 'group' => $group->name])]);

        return $user->is($request->user()) ? to_route('groups.index') : to_route('groups.show', $group);
    }
}
