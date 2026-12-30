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

namespace App\Http\Controllers;

use App\Actions\ProvisionNewUser;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\SubscriptionType;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The invited person's side of an invitation to an organisation or a group. The email's link
 * (with the token) leads to a page where someone without an account chooses a name and password,
 * and someone with an account signs in and accepts or declines. Signed-in users also find their
 * open invitations in the app.
 */
class InvitationController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * The signed-in user's open invitations.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('invitations/Index', [
            'invitations' => $user->pendingInvitations()
                ->with(['invitable', 'inviter:id,name'])
                ->latest()
                ->get()
                ->map(fn (Invitation $invitation): array => self::details($invitation))
                ->all(),
        ]);
    }

    /**
     * The page the email's link opens. What it offers depends on who opens it: a form to choose
     * a password (no account yet), accept and decline (signed in as the invited person), a hint
     * to sign out (signed in as someone else), or a message that the link no longer works.
     */
    public function show(Request $request, string $token): Response|SymfonyResponse
    {
        $invitation = Invitation::findByToken($token);

        if ($invitation === null || ! $invitation->isOpen()) {
            return Inertia::render('auth/Invitation', ['status' => 'invalid', 'invitation' => null, 'token' => $token, 'passwordRules' => '']);
        }

        /** @var User|null $user */
        $user = $request->user();
        $hasAccount = User::where('email', $invitation->email)->exists();

        if ($user === null && $hasAccount) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('Log in to answer the invitation.')]);

            return redirect()->guest(route('login'));
        }

        $status = match (true) {
            $user === null => 'register',
            Str::lower($user->email) === $invitation->email => 'answer',
            default => 'wrongAccount',
        };

        return Inertia::render('auth/Invitation', [
            'status' => $status,
            'invitation' => self::details($invitation),
            'token' => $token,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Someone without an account accepts: they get an account with the invited email address
     * (verified by following the link), are signed in, and join the organisation or group. Like
     * registration they get an unpaid subscription: an organisation one, or a personal one for a
     * group, which people join as personal users (1.6).
     */
    public function register(Request $request, string $token): RedirectResponse
    {
        $invitation = Invitation::findByToken($token);

        abort_if($invitation === null || ! $invitation->isOpen() || User::where('email', $invitation->email)->exists(), 404);

        $validated = $request->validate([
            'name' => $this->nameRules(),
            'password' => $this->passwordRules(),
        ]);

        $user = DB::transaction(function () use ($invitation, $validated): User {
            $user = app(ProvisionNewUser::class)->create(
                $validated['name'],
                $invitation->email,
                $validated['password'],
                $invitation->target() instanceof Group ? SubscriptionType::Personal : SubscriptionType::Organisation,
            );
            $user->forceFill(['email_verified_at' => now()])->save();

            $this->join($user, $invitation);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return $this->welcome($invitation);
    }

    /**
     * The invited person, signed in, accepts and joins the organisation or group. Someone already in other
     * organisations joins this one too: a user may belong to several.
     */
    public function accept(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        /** @var User $user */
        $user = $request->user();

        DB::transaction(fn () => $this->join($user, $invitation));

        return $this->welcome($invitation);
    }

    /**
     * The invited person, signed in, declines.
     */
    public function decline(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        $invitation->update(['declined_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You declined the invitation to :name.', ['name' => $invitation->target()->name])]);

        return to_route('invitations.index');
    }

    /**
     * Make the user a member with the invited role. In an organisation they also get its default rights to
     * create groups and to invite outsiders to them; someone who is already a member keeps their membership.
     */
    private function join(User $user, Invitation $invitation): void
    {
        $target = $invitation->target();

        if ($target instanceof Organisation) {
            if (! $target->members()->whereKey($user->id)->exists()) {
                $target->members()->attach($user->id, [
                    'is_admin' => $invitation->is_admin,
                    'can_create_groups' => $target->members_can_create_groups,
                    'can_invite_outsiders' => $target->members_can_invite_outsiders,
                ]);
            }
        } else {
            $target->members()->syncWithoutDetaching([$user->id => ['is_admin' => $invitation->is_admin]]);
        }

        $invitation->update(['accepted_at' => now()]);
    }

    /**
     * After joining: an organisation's members go to their calendar, a group's to the group.
     */
    private function welcome(Invitation $invitation): RedirectResponse
    {
        $target = $invitation->target();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Welcome to :name.', ['name' => $target->name])]);

        return $target instanceof Group ? to_route('groups.show', $target) : to_route('calendar');
    }

    /**
     * An invitation as the invitation pages show it.
     *
     * @return array{id: int, email: string, kind: 'organisation'|'group', name: string, invitedBy: string|null, isAdmin: bool, expiresAt: string}
     */
    private static function details(Invitation $invitation): array
    {
        $target = $invitation->target();

        return [
            'id' => $invitation->id,
            'email' => $invitation->email,
            'kind' => $target instanceof Group ? 'group' : 'organisation',
            'name' => $target->name,
            'invitedBy' => $invitation->inviter?->name,
            'isAdmin' => $invitation->is_admin,
            'expiresAt' => $invitation->expires_at->toDateString(),
        ];
    }
}
