<?php

namespace App\Domain\Placements\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-TUT-06: "you have N new students" — one per batch, never one per student.
 * Minimal data (SEC-22): a count and a link, no student names.
 */
class StudentsAssigned extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $count) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject((string) trans_choice('tutors.mail.assigned.subject', $this->count, ['count' => $this->count]))
            ->greeting((string) __('tutors.mail.greeting'))
            ->line((string) trans_choice('tutors.mail.assigned.line', $this->count, ['count' => $this->count]))
            ->action((string) __('tutors.mail.action'), route('placements.index'));
    }
}
