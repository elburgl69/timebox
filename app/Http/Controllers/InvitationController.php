<?php

namespace App\Http\Controllers;

use App\Actions\ProvisionNewUser;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The invited person's side of an invitation. The email's link (with the token) leads to a page
 * where someone without an account chooses a name and password, and someone with an account
 * signs in and accepts or declines. Signed-in users also find their open invitations in the app.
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
     * (verified by following the link), are signed in, and join the organisation.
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
            $user = app(ProvisionNewUser::class)->create($validated['name'], $invitation->email, $validated['password']);
            $user->forceFill(['email_verified_at' => now()])->save();

            $this->join($user, $invitation);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Welcome to :organisation.', ['organisation' => $invitation->organisation()->name])]);

        return to_route('calendar');
    }

    /**
     * The invited person, signed in, accepts and joins the organisation. They can't while they
     * are in another one: a user belongs to at most one organisation.
     */
    public function accept(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        /** @var User $user */
        $user = $request->user();

        if ($user->organisation() !== null) {
            throw ValidationException::withMessages(['invitation' => __('Leave your current organisation before joining another one.')]);
        }

        DB::transaction(fn () => $this->join($user, $invitation));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Welcome to :organisation.', ['organisation' => $invitation->organisation()->name])]);

        return to_route('calendar');
    }

    /**
     * The invited person, signed in, declines.
     */
    public function decline(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        $invitation->update(['declined_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You declined the invitation to :organisation.', ['organisation' => $invitation->organisation()->name])]);

        return to_route('invitations.index');
    }

    /**
     * Make the user a member with the invited role, and the organisation's default right to create groups.
     */
    private function join(User $user, Invitation $invitation): void
    {
        $organisation = $invitation->organisation();

        $organisation->members()->attach($user->id, [
            'is_admin' => $invitation->is_admin,
            'can_create_groups' => $organisation->members_can_create_groups,
        ]);

        $invitation->update(['accepted_at' => now()]);
    }

    /**
     * An invitation as the invitation pages show it.
     *
     * @return array{id: int, email: string, organisation: string, invitedBy: string|null, isAdmin: bool, expiresAt: string}
     */
    private static function details(Invitation $invitation): array
    {
        $organisation = $invitation->organisation();

        return [
            'id' => $invitation->id,
            'email' => $invitation->email,
            'organisation' => $organisation->name,
            'invitedBy' => $invitation->inviter?->name,
            'isAdmin' => $invitation->is_admin,
            'expiresAt' => $invitation->expires_at->toDateString(),
        ];
    }
}
