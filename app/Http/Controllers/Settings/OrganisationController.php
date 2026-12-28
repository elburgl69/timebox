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

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\InviteOrganisationAdministratorRequest;
use App\Http\Requests\Settings\StoreOrganisationRequest;
use App\Http\Requests\Settings\UpdateOrganisationRequest;
use App\Models\ApplicationSetting;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organisations on the server, for the application administrator: their seats (requirement 1.8) and
 * administrators, new organisations, and invitations for administrators. The members themselves are the
 * business of each organisation's own administrators, in User admin.
 */
class OrganisationController extends Controller
{
    /**
     * Show every organisation, by name.
     */
    public function index(): Response
    {
        $organisations = Organisation::query()
            ->withSeatsUsed()
            ->with(['admins', 'openAdministratorInvitations'])
            ->orderBy('name')
            ->get();

        return Inertia::render('settings/Organisations', [
            'organisations' => $organisations->map(fn (Organisation $organisation): array => [
                'id' => $organisation->id,
                'name' => $organisation->name,
                'seatLimit' => $organisation->seat_limit,
                'seatsUsed' => $organisation->seatsUsed(),
                'memberCount' => $organisation->members_count,
                'administrators' => $organisation->admins->pluck('name')->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
                'administratorInvitations' => $organisation->openAdministratorInvitations
                    ->sortBy('email')
                    ->map(fn (Invitation $invitation): array => [
                        'id' => $invitation->id,
                        'email' => $invitation->email,
                        'expiresAt' => $invitation->expires_at->toDateString(),
                    ])
                    ->values()
                    ->all(),
            ])->all(),
            'defaultSeatLimit' => ApplicationSetting::current()->default_organisation_seat_limit,
        ]);
    }

    /**
     * Create an organisation without members, and invite its first administrator.
     */
    public function store(StoreOrganisationRequest $request): RedirectResponse
    {
        /** @var User $applicationAdmin */
        $applicationAdmin = $request->user();

        /** @var array{Invitation, string} $issued */
        $issued = DB::transaction(function () use ($request, $applicationAdmin): array {
            $organisation = Organisation::create($request->safe()->only(['name', 'seat_limit']));

            return Invitation::issue($organisation, $request->administratorEmail(), $applicationAdmin, true);
        });
        [$invitation, $token] = $issued;

        $invitation->send($token);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':organisation has been created and an invitation has been sent to :email.', [
            'organisation' => $invitation->organisation()->name,
            'email' => $invitation->email,
        ])]);

        return to_route('organisations.index');
    }

    /**
     * Rename an organisation or change its seat limit.
     */
    public function update(UpdateOrganisationRequest $request, Organisation $organisation): RedirectResponse
    {
        $organisation->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':organisation has been saved.', ['organisation' => $organisation->name])]);

        return to_route('organisations.index');
    }

    /**
     * Invite someone to become an administrator of an organisation.
     */
    public function inviteAdministrator(InviteOrganisationAdministratorRequest $request, Organisation $organisation): RedirectResponse
    {
        /** @var User $applicationAdmin */
        $applicationAdmin = $request->user();
        [$invitation, $token] = Invitation::issue($organisation, $request->email(), $applicationAdmin, true);

        $invitation->send($token);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('An invitation has been sent to :email.', ['email' => $invitation->email])]);

        return to_route('organisations.index');
    }
}
