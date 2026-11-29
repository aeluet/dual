<?php

namespace App\Domain\Retention\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-RET-03: "these placements will be purged in N days". Minimal data (SEC-22): only counts per
 * cycle and academic year and the first date; the list with names and the ZIP of the reports are
 * behind the login, on the admin retention screen (the link). Queued and encrypted (SEC-20).
 */
class PurgeUpcoming extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * @param  list<array{cycle: string, year: string, count: int, first_date: string}>  $groups
     */
    public function __construct(
        public readonly array $groups,
        public readonly int $days,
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
            ->subject((string) __('retention.mail.notice.subject'))
            ->greeting((string) __('retention.mail.notice.greeting'))
            ->line((string) __('retention.mail.notice.line', ['days' => $this->days]));

        foreach ($this->groups as $group) {
            $mail->line((string) __('retention.mail.notice.group', $group));
        }

        return $mail
            ->line((string) __('retention.mail.notice.archive'))
            ->action((string) __('retention.mail.notice.action'), $this->url)
            ->line((string) __('retention.mail.notice.footer'));
    }
}
