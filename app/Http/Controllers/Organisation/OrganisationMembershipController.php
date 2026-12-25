<?php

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
