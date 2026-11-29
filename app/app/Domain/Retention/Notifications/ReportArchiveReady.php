<?php

namespace App\Domain\Retention\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-INF-03: "the ZIP of the reports is ready". No personal data at all: cycle code, academic
 * year, how many hours it stays available and a link to the admin screen (never the file).
 */
class ReportArchiveReady extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $cycle,
        public readonly string $year,
        public readonly int $hours,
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
            ->subject((string) __('retention.mail.archive.subject'))
            ->greeting((string) __('retention.mail.archive.greeting'))
            ->line((string) __('retention.mail.archive.line', ['cycle' => $this->cycle, 'year' => $this->year]))
            ->action((string) __('retention.mail.archive.action'), $this->url)
            ->line((string) __('retention.mail.archive.footer', ['hours' => $this->hours]));
    }
}
