<?php

namespace App\Http\Controllers\Organisation;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The base of the user admin controllers: they work on the organisation of the signed-in
 * administrator, and only on members and invitations of that organisation.
 */
abstract class OrganisationAdminController extends Controller
{
    /**
     * The organisation the signed-in user administers; 403 when they administer none.
     */
    protected function managedOrganisation(Request $request): Organisation
    {
        /** @var User $user */
        $user = $request->user();
        $organisation = $user->organisation();

        abort_if($organisation === null, 403);
        Gate::authorize('manageMembers', $organisation);

        return $organisation;
    }

    /**
     * 404 unless the invitation is one of this organisation's.
     */
    protected function ensureInvitationOf(Organisation $organisation, Invitation $invitation): void
    {
        abort_unless($invitation->invitable_type === $organisation->getMorphClass() && $invitation->invitable_id === $organisation->id, 404);
    }
}
