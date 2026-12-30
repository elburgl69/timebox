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

namespace App\Console\Commands;

use App\Actions\ProvisionNewUser;
use App\Concerns\ProfileValidationRules;
use App\Enums\SubscriptionType;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('timebox:create-administrator
    {--email= : The administrator\'s email address (default: TIMEBOX_ADMIN_EMAIL)}
    {--name= : Their name (default: TIMEBOX_ADMIN_NAME, or "Administrator")}
    {--password= : Their first password (default: the file in TIMEBOX_ADMIN_PASSWORD_FILE, or TIMEBOX_ADMIN_PASSWORD)}')]
#[Description('Create an application administrator, or make an existing user one (used by the Docker images)')]
class CreateAdministrator extends Command
{
    use ProfileValidationRules;

    /**
     * Create the application administrator, verified and with a calendar, settings and a personal subscription like
     * someone who signs up. A user who already has the email only becomes an administrator: their name and password
     * stay, so the password given here is only the first one, and running the command again changes nothing.
     *
     * The values come from the options, or else from the process environment. That is read with getenv() rather than
     * env(), so the password never ends up in the configuration cache.
     */
    public function handle(ProvisionNewUser $provisionNewUser): int
    {
        $email = $this->value('email', 'TIMEBOX_ADMIN_EMAIL');
        $existing = $email === null ? null : User::query()->where('email', $email)->first();

        if ($existing !== null) {
            $existing->forceFill(['beheerder' => true])->save();
            $this->info("{$email} is an application administrator.");

            return self::SUCCESS;
        }

        $input = [
            'email' => $email,
            'name' => $this->value('name', 'TIMEBOX_ADMIN_NAME') ?? 'Administrator',
            'password' => $this->password(),
        ];

        $validator = Validator::make($input, [
            'email' => $this->emailRules(),
            'name' => $this->nameRules(),
            'password' => ['required', 'string', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        /** @var array{email: string, name: string, password: string} $valid */
        $valid = $validator->validated();
        $administrator = $provisionNewUser->create($valid['name'], $valid['email'], $valid['password'], SubscriptionType::Personal);
        $administrator->forceFill(['beheerder' => true, 'email_verified_at' => now()])->save();

        $this->info("Created the application administrator {$email}.");

        return self::SUCCESS;
    }

    /**
     * The option, or else the environment variable, or null when neither is given.
     */
    private function value(string $option, string $variable): ?string
    {
        $value = $this->option($option);

        if (! is_string($value) || $value === '') {
            $value = getenv($variable);
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The password from the option, a Docker secret file, or the environment, in that order.
     */
    private function password(): ?string
    {
        $option = $this->option('password');

        if (is_string($option) && $option !== '') {
            return $option;
        }

        $file = getenv('TIMEBOX_ADMIN_PASSWORD_FILE');

        if (is_string($file) && $file !== '' && is_readable($file)) {
            $password = rtrim((string) file_get_contents($file), "\r\n");

            return $password === '' ? null : $password;
        }

        return $this->value('password', 'TIMEBOX_ADMIN_PASSWORD');
    }
}
