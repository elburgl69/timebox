<?php

namespace App\Http\Middleware;

use App\Models\ApplicationSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * When the application requires two-factor authentication (requirement 1.3), sends signed-in users
 * who haven't set it up to the security page, letting through only what they need to set it up or leave.
 */
class RequireTwoFactorAuthentication
{
    /**
     * The routes a user without two-factor authentication can still reach.
     *
     * @var list<string>
     */
    private const array ALLOWED_ROUTES = [
        'security.edit',
        'user-password.update',
        'two-factor.*',
        'password.confirm*',
        'passkey.*',
        'verification.*',
        'logout',
        'locale.update',
        'invitations.*',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User
            || $user->hasEnabledTwoFactorAuthentication()
            || $request->routeIs(...self::ALLOWED_ROUTES)
            || ! ApplicationSetting::current()->require_two_factor) {
            return $next($request);
        }

        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => __('Set up two-factor authentication to continue using the application.'),
        ]);

        return to_route('security.edit');
    }
}
