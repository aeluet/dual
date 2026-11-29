<?php

namespace App\Domain\Reports\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-INF-02: "the report is ready". Minimal personal data (SEC-22): the student's name and a link
 * to the placement file (Documents tab). Never the PDF, grades or reflections. Queued and
 * encrypted (SEC-20); only plain strings are serialised.
 */
class StudentReportReady extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $studentName,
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
            ->subject((string) __('reports.mail.subject'))
            ->greeting((string) __('reports.mail.greeting'))
            ->line((string) __('reports.mail.line', ['student' => $this->studentName]))
            ->action((string) __('reports.mail.action'), $this->url)
            ->line((string) __('reports.mail.footer'));
    }
}
