<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the application's language for the request: the signed-in user's saved language,
 * otherwise the one in the locale cookie, otherwise the configured default.
 */
class SetLocale
{
    /** The cookie that remembers the chosen language, also for guests. */
    public const string COOKIE = 'locale';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $cookie = $request->cookie(self::COOKIE);

        $locale = ($user instanceof User ? Locale::tryFrom((string) $user->locale) : null)
            ?? Locale::tryFrom(is_string($cookie) ? $cookie : '');

        if ($locale !== null) {
            App::setLocale($locale->value);
        }

        return $next($request);
    }
}
