<?php

namespace App\Domain\Tasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-TAR-06 reminder. Minimal personal data (SEC-22): student name + task type + due date and a
 * link to the app. Never DNI, grades or reflections. Queued and encrypted (SEC-20).
 * Only plain strings are serialised, never models.
 */
class TaskReminderNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $taskId,
        public readonly string $studentName,
        public readonly string $taskLabel,
        public readonly string $dueOn,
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
            ->subject((string) __('tasks.reminder.subject', ['task' => $this->taskLabel]))
            ->greeting((string) __('tasks.reminder.greeting'))
            ->line((string) __('tasks.reminder.line', ['task' => $this->taskLabel, 'student' => $this->studentName, 'date' => $this->dueOn]))
            ->action((string) __('tasks.reminder.action'), $this->url)
            ->line((string) __('tasks.reminder.footer'));
    }
}
