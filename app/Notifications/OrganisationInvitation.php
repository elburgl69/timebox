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

use App\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email that invites someone to join an organisation, with the link that carries the
 * invitation's token. The token is only here and in the link: the database has its hash.
 */
class OrganisationInvitation extends Notification
{
    /**
     * The email for this invitation to a organisation.
     *
     * @param  Invitation  $invitation  The invitation, for the organisation's name, the inviter and the expiry date.
     * @param  string  $token  The invitation's secret token. It goes into the link and is stored nowhere else.
     */
    public function __construct(public Invitation $invitation, public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $replacements = [
            'organisation' => $this->invitation->organisation()->name,
            'inviter' => $this->invitation->inviter->name ?? __('An administrator'),
            'app' => config('app.name'),
        ];

        return (new MailMessage)
            ->subject(__('Join :organisation on :app', $replacements))
            ->line(__(':inviter invites you to join :organisation on :app, to plan focus items and time boxes together.', $replacements))
            ->action(__('Accept the invitation'), route('invitations.show', $this->token))
            ->line(__('This invitation is valid until :date.', ['date' => $this->invitation->expires_at->translatedFormat('j F Y H:i')]))
            ->line(__('If you didn\'t expect this invitation, you can ignore this email.'));
    }
}
