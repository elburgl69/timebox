<?php

namespace App\Http\Controllers\Organisation;

use App\Http\Requests\Organisation\StoreOrganisationInvitationRequest;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\OrganisationInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * User admin: an organisation administrator invites people by email, resends and revokes invitations.
 */
class OrganisationInvitationController extends OrganisationAdminController
{
    /**
     * Invite an email address and send it the link.
     */
    public function store(StoreOrganisationInvitationRequest $request): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);

        /** @var User $inviter */
        $inviter = $request->user();
        [$invitation, $token] = Invitation::issue($organisation, $request->email(), $inviter, $request->boolean('is_admin'));

        $this->send($invitation, $token);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('An invitation has been sent to :email.', ['email' => $invitation->email])]);

        return to_route('organisation-users.index');
    }

    /**
     * Send the invitation again with a new link and expiry date; the old link stops working.
     */
    public function resend(Request $request, Invitation $invitation): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);
        $this->ensureInvitationOf($organisation, $invitation);
        abort_if($invitation->accepted_at !== null || $invitation->declined_at !== null, 404);

        // An expired invitation takes a seat again once it is renewed.
        if (! $invitation->isOpen() && ! $organisation->hasFreeSeat()) {
            throw ValidationException::withMessages(['invitation' => __('All seats of your organisation are taken.')]);
        }

        $this->send($invitation, $invitation->renew());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('An invitation has been sent to :email.', ['email' => $invitation->email])]);

        return to_route('organisation-users.index');
    }

    /**
     * Revoke an invitation: its link stops working and its seat is free again.
     */
    public function destroy(Request $request, Invitation $invitation): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);
        $this->ensureInvitationOf($organisation, $invitation);

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The invitation for :email has been revoked.', ['email' => $invitation->email])]);

        return to_route('organisation-users.index');
    }

    /**
     * Email the invitation, in the language the administrator uses.
     */
    private function send(Invitation $invitation, string $token): void
    {
        Notification::route('mail', $invitation->email)
            ->notify((new OrganisationInvitation($invitation, $token))->locale(app()->getLocale()));
    }
}
