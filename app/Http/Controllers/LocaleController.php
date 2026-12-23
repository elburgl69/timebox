<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

/**
 * Switches the application's language: remembered in a cookie, and on the account of a signed-in user.
 */
class LocaleController extends Controller
{
    /** How long the locale cookie lasts, in minutes (a year). */
    private const int COOKIE_MINUTES = 60 * 24 * 365;

    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::enum(Locale::class)],
        ]);

        $user = $request->user();

        if ($user instanceof User) {
            $user->update(['locale' => $validated['locale']]);
        }

        Cookie::queue(SetLocale::COOKIE, $validated['locale'], self::COOKIE_MINUTES);

        return back();
    }
}
