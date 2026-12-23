<?php

namespace App\Http\Middleware;

use App\Models\ApplicationSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides Fortify's registration routes while an administrator has closed registration.
 */
class EnsureRegistrationIsOpen
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(
            $request->routeIs('register', 'register.store') && ! ApplicationSetting::current()->registration_open,
            Response::HTTP_NOT_FOUND,
        );

        return $next($request);
    }
}
