<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects plain HTTP requests to HTTPS when `app.force_https` is on, and
 * tells browsers (HSTS) to keep using HTTPS for this host.
 */
class RedirectToHttps
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.force_https')) {
            return $next($request);
        }

        if (! $request->secure()) {
            return redirect()->secure(
                $request->getRequestUri(),
                $request->isMethodSafe() ? 301 : 308,
            );
        }

        URL::forceScheme('https');

        $response = $next($request);

        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        return $response;
    }
}
