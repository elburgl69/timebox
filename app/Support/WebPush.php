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

namespace App\Support;

/**
 * Whether this server can send web push alarms: only with VAPID keys (`php artisan webpush:vapid`). Without them the
 * alarm of a started time box only works while Timebox is open.
 */
class WebPush
{
    /**
     * Whether both VAPID keys are set.
     */
    public static function isConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    /**
     * The public VAPID key that devices subscribe with, or null when web push isn't configured.
     */
    public static function publicKey(): ?string
    {
        return self::isConfigured() ? (string) config('webpush.vapid.public_key') : null;
    }
}
