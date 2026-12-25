<?php

namespace App\Actions;

use App\Models\ApplicationSetting;
use App\Models\User;

/**
 * Creates a user with what every user has: a timebox calendar, and timebox settings from the
 * application defaults. Used by registration and by accepting an invitation as a new user.
 */
class ProvisionNewUser
{
    public function create(string $name, string $email, string $password): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'locale' => app()->getLocale(),
        ]);

        $user->timeboxCalendar()->create();
        $user->settings()->create(ApplicationSetting::current()->newUserSettingDefaults());

        return $user;
    }
}
