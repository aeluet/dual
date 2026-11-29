<?php

namespace App\Domain\Reflections\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-REF-04: reminder to the student on day 25 when this month's reflection is not submitted.
 * Minimal personal data (SEC-22): first name, month and deadline, plus a link to the app.
 * Never the reflection text (there may be a draft). Queued and encrypted (SEC-20);
 * only plain strings are serialised, never models.
 */
class ReflectionReminderNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $placementId,
        public readonly string $firstName,
        public readonly string $monthLabel,
        public readonly string $deadline,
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
            ->subject((string) __('reflections.reminder.subject', ['month' => $this->monthLabel]))
            ->greeting((string) __('reflections.reminder.greeting', ['name' => $this->firstName]))
            ->line((string) __('reflections.reminder.line', ['month' => $this->monthLabel, 'date' => $this->deadline]))
            ->action((string) __('reflections.reminder.action'), $this->url)
            ->line((string) __('reflections.reminder.footer'));
    }
}
