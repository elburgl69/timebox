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

use App\Models\TimeboxItem;
use App\Support\WebPush;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * The alarm of a started time box, sent by web push to its owner's devices when it is due: time to write in the focus
 * item's log. Clicking it opens that log (the `log` parameter of the calendar). Sent at once, not queued.
 */
class TimeboxAlarm extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public TimeboxItem $timeboxItem) {}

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
        $timeboxItem = $this->timeboxItem;
        $settings = $timeboxItem->timeboxCalendar->user->timeboxSettings();
        $endsLater = $timeboxItem->alarm_at !== null && $timeboxItem->alarm_at->lessThan($timeboxItem->endMoment($settings));

        return (new WebPushMessage)
            ->title($endsLater
                ? __('Time box ending: :title', ['title' => $timeboxItem->title])
                : __('Time box ended: :title', ['title' => $timeboxItem->title]))
            ->body(__('Write in the log what you got done.'))
            ->icon('/pwa-192x192.png')
            ->tag('timebox-alarm-'.$timeboxItem->id)
            ->requireInteraction()
            ->data([
                'url' => route('calendar', ['date' => $timeboxItem->starts_at->toDateString(), 'log' => $timeboxItem->id]),
                'timeboxItemId' => $timeboxItem->id,
                'focusItemId' => $timeboxItem->focus_item_id,
            ]);
    }
}
