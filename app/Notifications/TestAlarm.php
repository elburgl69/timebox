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

namespace App\Notifications;

use App\Support\WebPush;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * A test alarm from Settings → Timebox, so users can see that alarms reach their devices, and how they look.
 */
class TestAlarm extends Notification
{
    /**
     * Get the notification's delivery channels: web push, when this server has VAPID keys.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return WebPush::isConfigured() ? [WebPushChannel::class] : [];
    }

    /**
     * The push message, in the language the notification is sent in.
     */
    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title(__('Timebox alarms work'))
            ->body(__('This is how the alarm of a time box looks on this device.'))
            ->icon('/pwa-192x192.png')
            ->tag('timebox-test-alarm')
            ->data(['url' => route('timebox-settings.edit')]);
    }
}
