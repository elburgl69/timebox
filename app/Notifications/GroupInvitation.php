<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email that invites someone to join a group, with the link that carries the invitation's
 * token. The token is only here and in the link: the database has its hash.
 */
class GroupInvitation extends Notification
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
            'group' => $this->invitation->target()->name,
            'inviter' => $this->invitation->inviter->name ?? __('A group administrator'),
            'app' => config('app.name'),
        ];

        return (new MailMessage)
            ->subject(__('Join the group :group on :app', $replacements))
            ->line(__(':inviter invites you to join the group :group on :app, to plan focus items and time boxes together.', $replacements))
            ->action(__('Accept the invitation'), route('invitations.show', $this->token))
            ->line(__('This invitation is valid until :date.', ['date' => $this->invitation->expires_at->translatedFormat('j F Y H:i')]))
            ->line(__('If you didn\'t expect this invitation, you can ignore this email.'));
    }
}
