<?php

namespace App\Http\Controllers\Group;

use App\Http\Controllers\Controller;
use App\Http\Requests\Group\StoreGroupInvitationRequest;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\GroupInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

/**
 * A group administrator invites people by email (requirement 1.4), resends and revokes invitations.
 */
class GroupInvitationController extends Controller
{
    /**
     * Invite an email address and send it the link.
     */
    public function store(StoreGroupInvitationRequest $request, Group $group): RedirectResponse
    {
        /** @var User $inviter */
        $inviter = $request->user();
        [$invitation, $token] = Invitation::issue($group, $request->email(), $inviter, $request->boolean('is_admin'));

        $this->send($invitation, $token);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('An invitation has been sent to :email.', ['email' => $invitation->email])]);

        return to_route('groups.show', $group);
    }

    /**
     * Send the invitation again with a new link and expiry date; the old link stops working.
     */
    public function resend(Group $group, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('manage', $group);
        $this->ensureInvitationOf($group, $invitation);
        abort_if($invitation->accepted_at !== null || $invitation->declined_at !== null, 404);

        $this->send($invitation, $invitation->renew());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('An invitation has been sent to :email.', ['email' => $invitation->email])]);

        return to_route('groups.show', $group);
    }

    /**
     * Revoke an invitation: its link stops working.
     */
    public function destroy(Group $group, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('manage', $group);
        $this->ensureInvitationOf($group, $invitation);

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The invitation for :email has been revoked.', ['email' => $invitation->email])]);

        return to_route('groups.show', $group);
    }

    /**
     * 404 unless the invitation is one of this group's.
     */
    private function ensureInvitationOf(Group $group, Invitation $invitation): void
    {
        abort_unless($invitation->invitable_type === $group->getMorphClass() && $invitation->invitable_id === $group->id, 404);
    }

    /**
     * Email the invitation, in the language the administrator uses.
     */
    private function send(Invitation $invitation, string $token): void
    {
        Notification::route('mail', $invitation->email)
            ->notify((new GroupInvitation($invitation, $token))->locale(app()->getLocale()));
    }
}
