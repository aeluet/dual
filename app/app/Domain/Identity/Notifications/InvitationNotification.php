<?php

namespace App\Domain\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Activation email. Minimal personal data (SEC-22): greeting + link + expiry.
 * $audience selects the texts: 'staff' (admins/tutors) or 'student' (E7).
 */
class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $url,
        public readonly int $ttlDays,
        public readonly string $audience = 'staff',
        public readonly ?string $mailLocale = null,
    ) {
        $this->locale = $mailLocale;
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $prefix = 'identity.invitation.mail.'.$this->audience;

        return (new MailMessage)
            ->subject((string) __($prefix.'.subject'))
            ->greeting((string) __('identity.invitation.mail.greeting'))
            ->line((string) __($prefix.'.intro'))
            ->action((string) __('identity.invitation.mail.action'), $this->url)
            ->line((string) __('identity.invitation.mail.expires', ['days' => $this->ttlDays]))
            ->line((string) __('identity.invitation.mail.ignore'));
    }
}
