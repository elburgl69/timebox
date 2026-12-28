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
use App\Models\GroupMembership;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Groups (requirements 1.4–1.6, 1.12): a user's groups, creating one, and a group's page, where
 * members see who is in it and administrators rename or delete it.
 */
class GroupController extends Controller
{
    /**
     * The groups the user belongs to, and whether they may create one.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('groups/Index', [
            'canCreateGroups' => $user->can('create', Group::class),
            'groups' => $user->groups()
                ->withCount('members')
                ->orderBy('name')
                ->get()
                ->map(function (Group $group): array {
                    /** @var GroupMembership $membership */
                    $membership = $group->getRelation('pivot');

                    return [
                        'id' => $group->id,
                        'name' => $group->name,
                        'memberCount' => (int) $group->getAttribute('members_count'),
                        'isAdmin' => $membership->is_admin,
                    ];
                })
                ->all(),
        ]);
    }

    /**
     * Create a group with the user as its first administrator.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Group::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate(['name' => ['required', 'string', 'max:80']]);

        $group = DB::transaction(function () use ($user, $validated): Group {
            $group = $user->ownedGroups()->create(['name' => $validated['name']]);
            $group->members()->attach($user->id, ['is_admin' => true]);

            return $group;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The group :name has been created.', ['name' => $group->name])]);

        return to_route('groups.show', $group);
    }

    /**
     * The group's members; for administrators also the invitations that haven't been answered.
     */
    public function show(Request $request, Group $group): Response
    {
        Gate::authorize('view', $group);

        /** @var User $user */
        $user = $request->user();
        $isAdmin = $group->hasAdmin($user);

        return Inertia::render('groups/Show', [
            'group' => [
                'id' => $group->id,
                'name' => $group->name,
                'isAdmin' => $isAdmin,
                'canLeave' => ! $group->isLastAdmin($user),
            ],
            'members' => $group->members()
                ->orderByPivot('is_admin', 'desc')
                ->orderBy('name')
                ->get()
                ->map(function (User $member) use ($user): array {
                    /** @var GroupMembership $membership */
                    $membership = $member->getRelation('pivot');

                    return [
                        'id' => $member->id,
                        'name' => $member->name,
                        'email' => $member->email,
                        'isAdmin' => $membership->is_admin,
                        'isMe' => $member->is($user),
                        'joinedAt' => $membership->created_at?->toDateString(),
                    ];
                })
                ->all(),
            'invitations' => ! $isAdmin ? [] : $group->invitations()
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
     * Rename the group.
     */
    public function update(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('manage', $group);

        $group->update($request->validate(['name' => ['required', 'string', 'max:80']]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Group updated.')]);

        return to_route('groups.show', $group);
    }

    /**
     * Delete the group and its invitations. The members keep their accounts and focus items.
     */
    public function destroy(Group $group): RedirectResponse
    {
        Gate::authorize('manage', $group);

        DB::transaction(function () use ($group): void {
            $group->invitations()->delete();
            $group->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The group :name has been deleted.', ['name' => $group->name])]);

        return to_route('groups.index');
    }
}
