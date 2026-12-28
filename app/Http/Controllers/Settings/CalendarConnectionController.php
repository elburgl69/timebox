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
use App\Models\CalendarConnection;
use App\Models\User;
use App\Support\Microsoft\OutlookCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use SocialiteProviders\Microsoft\Provider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Connects a user's Outlook calendar (Microsoft 365 or a personal Microsoft account) through Microsoft's sign-in.
 */
class CalendarConnectionController extends Controller
{
    /**
     * Session key: Microsoft said the user's organisation has to allow Timebox first.
     */
    private const string ADMIN_CONSENT_REQUIRED = 'microsoft_admin_consent_required';

    /**
     * Show the connected calendars settings page.
     */
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $connection = $user->calendarConnection;

        return Inertia::render('settings/Calendars', [
            'microsoft' => [
                'configured' => CalendarConnection::microsoftIsConfigured(),
                'connection' => $connection ? [
                    'accountEmail' => $connection->account_email,
                    'accountName' => $connection->account_name,
                    'needsReconnect' => $connection->needs_reconnect,
                ] : null,
                'adminConsentUrl' => $request->session()->get(self::ADMIN_CONSENT_REQUIRED) === true ? OutlookCalendar::adminConsentUrl() : null,
            ],
        ]);
    }

    /**
     * Send the user to Microsoft to sign in and allow access to their calendar.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        abort_unless(CalendarConnection::microsoftIsConfigured(), 404);

        /** @var Provider $provider */
        $provider = Socialite::driver('microsoft');

        return $provider->setScopes(OutlookCalendar::SCOPES)->with(['prompt' => 'select_account'])->redirect();
    }

    /**
     * Store the account Microsoft sent the user back with, and its tokens. Microsoft also comes
     * here after a Microsoft 365 administrator used the admin consent link, which is why this
     * route doesn't require a login: that administrator may have no Timebox account.
     */
    public function callback(Request $request): RedirectResponse
    {
        abort_unless(CalendarConnection::microsoftIsConfigured(), 404);

        if ($request->has('admin_consent')) {
            return $this->afterAdminConsent($request);
        }

        if ($request->user() === null) {
            return redirect()->guest(route('login'));
        }

        if ($request->filled('error')) {
            if ($this->needsAdminConsent($request)) {
                $request->session()->put(self::ADMIN_CONSENT_REQUIRED, true);

                return to_route('calendar-connections.edit');
            }

            return $this->backWithToast('warning', $this->refusalMessage($request));
        }

        try {
            /** @var SocialiteUser $account */
            $account = Socialite::driver('microsoft')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->backWithToast('error', __('Your Outlook calendar could not be connected. Try again.'));
        }

        $grantedScopes = array_map(Str::lower(...), $account->approvedScopes);

        if (! in_array('calendars.readwrite', $grantedScopes, true)) {
            return $this->backWithToast('error', __('Timebox needs access to your calendar. Allow it when Microsoft asks.'));
        }

        /** @var User $user */
        $user = $request->user();

        $user->calendarConnection()->updateOrCreate([], [
            'provider' => CalendarConnection::MICROSOFT,
            'account_id' => (string) $account->getId(),
            'account_email' => $account->getEmail(),
            'account_name' => $account->getName(),
            'access_token' => $account->token,
            'refresh_token' => $account->refreshToken,
            'token_expires_at' => now()->addSeconds($account->expiresIn ?: 3600),
            'needs_reconnect' => false,
        ]);

        $request->session()->forget(self::ADMIN_CONSENT_REQUIRED);

        return $this->backWithToast('success', __('Your Outlook calendar is connected.'));
    }

    /**
     * Disconnect the user's Outlook calendar: its tokens are deleted.
     */
    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->calendarConnection()->delete();

        return $this->backWithToast('success', __('Your Outlook calendar is disconnected.'));
    }

    /**
     * A Microsoft 365 administrator allowed (or refused) Timebox for their whole organisation
     * with the admin consent link: no calendar was connected, so say what did happen.
     */
    private function afterAdminConsent(Request $request): RedirectResponse
    {
        $allowed = ! $request->filled('error') && strcasecmp((string) $request->query('admin_consent'), 'true') === 0;

        Inertia::flash('toast', $allowed
            ? ['type' => 'success', 'message' => __('Timebox is now allowed in your organisation: its users can connect their Outlook calendar.')]
            : ['type' => 'warning', 'message' => __('Timebox was not allowed in your organisation.')]);

        return to_route($request->user() === null ? 'home' : 'calendar-connections.edit');
    }

    /**
     * Whether the user's organisation has to allow Timebox first, from the AADSTS code in
     * Microsoft's error description: 90094, 90095 (with an approval request form) or 65001.
     * The connected calendars page then shows the admin consent link until the user connects.
     */
    private function needsAdminConsent(Request $request): bool
    {
        return $request->query('error') === 'consent_required'
            || preg_match('/AADSTS(90094|90095|65001)\b/', (string) $request->query('error_description')) === 1;
    }

    /**
     * Why Microsoft sent the user back without a connection otherwise: the user declined or
     * asked the administrator for approval (65004), or cancelled.
     */
    private function refusalMessage(Request $request): string
    {
        if (str_contains((string) $request->query('error_description'), 'AADSTS65004')) {
            return __('Your Outlook calendar was not connected. If you asked your administrator for approval, connect again once it has been given.');
        }

        return __('Connecting your Outlook calendar was cancelled.');
    }

    /**
     * Back to the connected calendars page with a toast; the types are the ones the frontend
     * shows (`FlashToast` in `types/ui.ts`).
     *
     * @param  'success'|'info'|'warning'|'error'  $type
     */
    private function backWithToast(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('calendar-connections.edit');
    }
}
