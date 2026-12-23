<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ApplicationSettingsUpdateRequest;
use App\Models\ApplicationSetting;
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
