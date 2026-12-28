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

use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organisation's own settings, for its administrators: its name, and what new members may do with groups
 * (requirements 1.12 and 1.13). Each member's own rights are set on the Users page.
 */
class OrganisationSettingsController extends OrganisationAdminController
{
    /**
     * Show the organisation's settings page.
     */
    public function edit(Organisation $organisation): Response
    {
        return Inertia::render('organisation/Settings', [
            'organisation' => ['id' => $organisation->id, 'name' => $organisation->name],
            'settings' => [
                'name' => $organisation->name,
                'members_can_create_groups' => $organisation->members_can_create_groups,
                'members_can_invite_outsiders' => $organisation->members_can_invite_outsiders,
            ],
        ]);
    }

    /**
     * Save the organisation's name and the rights new members start with, and go back to the settings page.
     */
    public function update(Request $request, Organisation $organisation): RedirectResponse
    {
        $organisation->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'members_can_create_groups' => ['required', 'boolean'],
            'members_can_invite_outsiders' => ['required', 'boolean'],
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation settings updated.')]);

        return to_route('organisation-settings.edit', $organisation);
    }
}
