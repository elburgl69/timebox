<?php

namespace App\Http\Requests\Organisation;

use App\Models\Organisation;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * An administrator invites someone to their organisation: an email address that has no open
 * invitation yet and doesn't belong to a member of any organisation, while a seat is free.
 */
class StoreOrganisationInvitationRequest extends FormRequest
{
    /**
     * Only an administrator of an organisation invites people to it.
     */
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();
        $organisation = $user->organisation();

        return $organisation !== null && $user->can('manageMembers', $organisation);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                $email = Str::lower((string) $value);
                $organisation = $this->organisation();

                if ($organisation->invitations()->open()->forEmail($email)->exists()) {
                    $fail(__('This person has already been invited.'));
                } elseif (User::where('email', $email)->whereHas('organisations')->exists()) {
                    $fail(__('This person is already a member of an organisation.'));
                } elseif (! $organisation->hasFreeSeat()) {
                    $fail(__('All seats of your organisation are taken.'));
                }
            }],
            'is_admin' => ['required', 'boolean'],
        ];
    }

    public function organisation(): Organisation
    {
        /** @var User $user */
        $user = $this->user();

        /** @var Organisation */
        return $user->organisation();
    }

    /**
     * The invited email address, lowercased as invitations store it.
     */
    public function email(): string
    {
        return Str::lower($this->string('email')->toString());
    }
}
