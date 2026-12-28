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

namespace App\Actions\Fortify;

use App\Actions\ProvisionNewUser;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\SubscriptionType;
use App\Models\ApplicationSetting;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user, with their timebox calendar, default settings
     * and an unpaid subscription for the chosen membership model (requirements 1.1–1.9).
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'membership_type' => ['required', Rule::enum(SubscriptionType::class)],
            'group_name' => ['required_if:membership_type,'.SubscriptionType::Group->value, 'nullable', 'string', 'max:80'],
            'organisation_name' => ['required_if:membership_type,'.SubscriptionType::Organisation->value, 'nullable', 'string', 'max:255'],
        ])->validate();

        $membershipType = SubscriptionType::from($input['membership_type']);

        return DB::transaction(function () use ($input, $membershipType): User {
            $user = app(ProvisionNewUser::class)->create($input['name'], $input['email'], $input['password']);

            $user->subscriptions()->create([
                'type' => $membershipType,
                'trial' => false,
                'valid_until' => null,
                'paid_at' => null,
            ]);

            match ($membershipType) {
                SubscriptionType::Personal => null,
                SubscriptionType::Group => $this->createGroup($user, $input['group_name']),
                SubscriptionType::Organisation => $this->createOrganisation($user, $input['organisation_name']),
            };

            return $user;
        });
    }

    /**
     * Create the group the user registered for, with the user as its owner and first administrator.
     */
    private function createGroup(User $user, string $name): void
    {
        $group = $user->ownedGroups()->create(['name' => $name]);
        $group->members()->attach($user, ['is_admin' => true]);
    }

    /**
     * Create the organisation the user registered for, with the user as its administrator.
     */
    private function createOrganisation(User $user, string $name): void
    {
        Organisation::create(['name' => $name, 'seat_limit' => ApplicationSetting::current()->default_organisation_seat_limit])
            ->members()
            ->attach($user, ['is_admin' => true]);
    }
}
