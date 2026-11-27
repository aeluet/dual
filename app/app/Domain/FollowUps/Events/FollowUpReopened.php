<?php

namespace App\Domain\FollowUps\Events;

use App\Domain\FollowUps\Models\FollowUp;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A closed follow-up has been reopened by its tutor (RF-SEG-05). Its task goes back to pending.
 * Emitted automatically by Tasks\Observers\FollowUpTaskObserver (status closed → open).
 */
final class FollowUpReopened implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly FollowUp $followUp) {}
}
