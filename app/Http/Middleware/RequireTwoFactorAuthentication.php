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
        'offline',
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
