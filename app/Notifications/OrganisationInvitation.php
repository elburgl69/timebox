<?php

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
