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

use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\OrganisationMembership;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * User admin: an organisation administrator manages the organisation's members (requirements 1.9–1.12).
 */
class OrganisationUserController extends OrganisationAdminController
{
    /**
     * Show the members, the invitations that haven't been answered, and the seats.
     */
    public function index(Request $request, Organisation $organisation): Response
    {
        return Inertia::render('organisation/Users', [
            'organisation' => [
                'id' => $organisation->id,
                'name' => $organisation->name,
                'seatLimit' => $organisation->seat_limit,
                'seatsUsed' => $organisation->seatsUsed(),
            ],
            'members' => $organisation->members()
                ->orderByPivot('is_admin', 'desc')
                ->orderBy('name')
                ->get()
                ->map(function (User $member) use ($request): array {
                    /** @var OrganisationMembership $membership */
                    $membership = $member->getRelation('pivot');

                    return [
                        'id' => $member->id,
                        'name' => $member->name,
                        'email' => $member->email,
                        'isAdmin' => $membership->is_admin,
                        'canCreateGroups' => $membership->can_create_groups,
                        'canInviteOutsiders' => $membership->can_invite_outsiders,
                        'isMe' => $member->is($request->user()),
                        'joinedAt' => $membership->created_at?->toDateString(),
                    ];
                })
                ->all(),
            'invitations' => $organisation->invitations()
                ->unanswered()
                ->with('inviter:id,name')
                ->latest()
                ->get()
                ->map(fn (Invitation $invitation): array => [
                    'id' => $invitation->id,
                    'email' => $invitation->email,
                    'isAdmin' => $invitation->is_admin,
                    'invitedBy' => $invitation->inviter?->name,
                    'expiresAt' => $invitation->expires_at->toDateString(),
                    'isExpired' => ! $invitation->isOpen(),
                ])
                ->all(),
        ]);
    }

    /**
     * Change a member's role or their right to create groups.
     */
    public function update(Request $request, Organisation $organisation, User $user): RedirectResponse
    {
        $organisation->members()->whereKey($user->id)->firstOrFail();

        $validated = $request->validate([
            'is_admin' => ['sometimes', 'boolean'],
            'can_create_groups' => ['sometimes', 'boolean'],
            'can_invite_outsiders' => ['sometimes', 'boolean'],
        ]);

        if (($validated['is_admin'] ?? true) === false && $organisation->isLastAdmin($user)) {
            throw ValidationException::withMessages(['is_admin' => __('An organisation needs at least one administrator.')]);
        }

        $organisation->members()->updateExistingPivot($user->id, $validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been updated.', ['name' => $user->name])]);

        return to_route('organisation-users.index', $organisation);
    }

    /**
     * Remove a member from the organisation. Their account stays: they keep using Timebox on their own.
     */
    public function destroy(Request $request, Organisation $organisation, User $user): RedirectResponse
    {
        $organisation->members()->whereKey($user->id)->firstOrFail();

        if ($organisation->isLastAdmin($user)) {
            throw ValidationException::withMessages(['user' => __('An organisation needs at least one administrator.')]);
        }

        $organisation->members()->detach($user->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been removed from :organisation.', ['name' => $user->name, 'organisation' => $organisation->name])]);

        return $user->is($request->user()) ? to_route('calendar') : to_route('organisation-users.index', $organisation);
    }
}
