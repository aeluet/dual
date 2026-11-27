<?php

namespace App\Domain\Placements\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-TUT-04: the previous tutor is told that N of their students now have another tutor.
 * Minimal data (SEC-22): a count only.
 */
class StudentsReassigned extends Notification implements ShouldBeEncrypted, ShouldQueue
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
            ->subject((string) trans_choice('tutors.mail.reassigned.subject', $this->count, ['count' => $this->count]))
            ->greeting((string) __('tutors.mail.greeting'))
            ->line((string) trans_choice('tutors.mail.reassigned.line', $this->count, ['count' => $this->count]))
            ->action((string) __('tutors.mail.action'), route('placements.index'));
    }
}
