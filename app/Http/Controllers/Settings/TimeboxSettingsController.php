<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\TimeboxSettingsUpdateRequest;
use App\Models\User;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The user's own timebox settings (requirement 5.7), which the calendar page follows.
 */
class TimeboxSettingsController extends Controller
{
    /**
     * Show the timebox settings page.
     */
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/Timebox', [
            'settings' => $user->timeboxSettings()->toForm(),
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    /**
     * Update the user's timebox settings.
     */
    public function update(TimeboxSettingsUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->timeboxSettings()->update($request->settings());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Timebox settings updated.')]);

        return to_route('timebox-settings.edit');
    }
}
