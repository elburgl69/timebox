<?php

namespace App\Http\Controllers\Organisation;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organisation's own settings, for its administrators: its name, and what members may do
 * with groups (requirements 1.12 and 1.13; groups use them once they exist).
 */
class OrganisationSettingsController extends OrganisationAdminController
{
    public function edit(Request $request): Response
    {
        $organisation = $this->managedOrganisation($request);

        return Inertia::render('organisation/Settings', [
            'settings' => [
                'name' => $organisation->name,
                'members_can_create_groups' => $organisation->members_can_create_groups,
                'members_can_invite_outsiders' => $organisation->members_can_invite_outsiders,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);

        $organisation->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'members_can_create_groups' => ['required', 'boolean'],
            'members_can_invite_outsiders' => ['required', 'boolean'],
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation settings updated.')]);

        return to_route('organisation-settings.edit');
    }
}
