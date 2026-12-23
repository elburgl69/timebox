<?php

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
     * Store the account Microsoft sent the user back with, and its tokens.
     */
    public function callback(Request $request): RedirectResponse
    {
        abort_unless(CalendarConnection::microsoftIsConfigured(), 404);

        if ($request->filled('error')) {
            return $this->backWithToast('warning', __('Connecting your Outlook calendar was cancelled.'));
        }

        try {
            /** @var SocialiteUser $account */
            $account = Socialite::driver('microsoft')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->backWithToast('negative', __('Your Outlook calendar could not be connected. Try again.'));
        }

        $grantedScopes = array_map(Str::lower(...), $account->approvedScopes);

        if (! in_array('calendars.readwrite', $grantedScopes, true)) {
            return $this->backWithToast('negative', __('Timebox needs access to your calendar. Allow it when Microsoft asks.'));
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

    private function backWithToast(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('calendar-connections.edit');
    }
}
