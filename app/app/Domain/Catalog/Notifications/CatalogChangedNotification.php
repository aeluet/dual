<?php

namespace App\Domain\Catalog\Notifications;

use App\Domain\Catalog\Models\Cycle;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * C-12: a tutor changed the IE catalogue of a cycle; the other tutors of the cycle and the admins are told.
 * Minimal content (SEC-22): cycle, who and what kind of change, with a link to the app.
 */
final class CatalogChangedNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $cycleId,
        public readonly string $cycleCode,
        public readonly string $cycleName,
        public readonly string $actorName,
        public readonly string $change,   // import | module | outcome
        public readonly int $count = 1,
    ) {}

    public static function for(Cycle $cycle, User $actor, string $change, int $count): self
    {
        return new self($cycle->id, $cycle->code, $cycle->name_eu, $actor->name, $change, $count);
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isAdmin = $notifiable instanceof User && $notifiable->isAdmin();
        $url = route($isAdmin ? 'admin.catalog.show' : 'tutor.catalog.show', ['cycle' => $this->cycleId]);
        $params = ['cycle' => $this->cycleCode.' · '.$this->cycleName, 'actor' => $this->actorName, 'count' => $this->count];

        return (new MailMessage)
            ->subject((string) __('catalog.notification.subject', ['cycle' => $this->cycleCode]))
            ->line((string) __('catalog.notification.changes.'.$this->change, $params))
            ->action((string) __('catalog.notification.action'), $url)
            ->line((string) __('catalog.notification.footer'));
    }
}
