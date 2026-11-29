<?php

namespace App\Domain\Exports\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E16: "your export is ready". No data from the file and no attachment: the kind, the expiry and
 * a link to "Exportaciones", where the admin downloads it after logging in (SEC-18, SEC-22).
 * Queued and encrypted (SEC-20).
 */
class ExportReady extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $kind,
        public readonly string $expiresAt,
        public readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject((string) __('exports.mail.subject', ['kind' => $this->kind]))
            ->greeting((string) __('exports.mail.greeting'))
            ->line((string) __('exports.mail.line', ['kind' => $this->kind, 'date' => $this->expiresAt]))
            ->action((string) __('exports.mail.action'), $this->url)
            ->line((string) __('exports.mail.footer'));
    }
}
