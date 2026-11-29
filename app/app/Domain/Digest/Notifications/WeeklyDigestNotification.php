<?php

namespace App\Domain\Digest\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E16 · RF-TAR-07 weekly digest. Minimal data (SEC-22): only counts, the week and a link to
 * "Mis tareas" — no student names, DNI, grades or reflections. Queued and encrypted (SEC-20).
 * Lines with a zero count are left out; the opt-out is explained in the footer.
 */
class WeeklyDigestNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /** Order of the lines in the e-mail. */
    public const LINES = ['tasks_overdue', 'tasks_this_week', 'follow_ups_overdue', 'follow_ups_upcoming', 'evaluations_pending'];

    /** @param  array<string, int>  $counts */
    public function __construct(
        public readonly array $counts,
        public readonly string $week,
        public readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject((string) __('digest.mail.subject', ['week' => $this->week]))
            ->greeting((string) __('digest.mail.greeting'))
            ->line((string) __('digest.mail.intro', ['week' => $this->week]));

        foreach (self::LINES as $key) {
            $count = (int) ($this->counts[$key] ?? 0);
            if ($count > 0) {
                $mail->line((string) __('digest.mail.lines.'.$key, ['count' => $count, 'days' => $this->days($key)]));
            }
        }

        return $mail
            ->action((string) __('digest.mail.action'), $this->url)
            ->line((string) __('digest.mail.footer'));
    }

    private function days(string $key): int
    {
        return match ($key) {
            'follow_ups_upcoming' => (int) config('dual.digest.follow_up_days', 14),
            'evaluations_pending' => (int) config('dual.digest.evaluation_days', 14),
            default => 7,
        };
    }
}
