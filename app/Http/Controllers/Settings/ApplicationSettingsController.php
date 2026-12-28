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
use App\Http\Requests\Settings\ApplicationSettingsUpdateRequest;
use App\Models\ApplicationSetting;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The application-wide settings, for administrators (beheerders) only.
 */
class ApplicationSettingsController extends Controller
{
    /**
     * Show the application settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Application', [
            'settings' => ApplicationSetting::current()->toForm(),
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    /**
     * Update the application settings.
     */
    public function update(ApplicationSettingsUpdateRequest $request): RedirectResponse
    {
        ApplicationSetting::current()->update($request->settings());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application settings updated.')]);

        return to_route('application-settings.edit');
    }
}
