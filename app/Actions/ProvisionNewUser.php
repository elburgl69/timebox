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

namespace App\Actions;

use App\Enums\SubscriptionType;
use App\Models\ApplicationSetting;
use App\Models\User;

/**
 * Creates a user with what every user has: a timebox calendar, timebox settings from the application
 * defaults and an unpaid subscription. Used by registration and by accepting an invitation as a new user.
 */
class ProvisionNewUser
{
    /**
     * Create the user with their calendar, their settings and an unpaid subscription of the membership type they
     * signed up for (5.4: no trial, not valid until paid). Their language is the one they signed up in.
     *
     * @param  string  $password  The password as the user typed it; the model hashes it.
     */
    public function create(string $name, string $email, string $password, SubscriptionType $subscriptionType): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'locale' => app()->getLocale(),
        ]);

        $user->timeboxCalendar()->create();
        $user->settings()->create(ApplicationSetting::current()->newUserSettingDefaults());
        $user->subscriptions()->create([
            'type' => $subscriptionType,
            'trial' => false,
            'valid_until' => null,
            'paid_at' => null,
        ]);

        return $user;
    }
}
