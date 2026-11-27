<?php

namespace App\Domain\FollowUps\Events;

use App\Domain\FollowUps\Models\FollowUp;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A follow-up (jarraipena) has been closed (RF-SEG-*). Closes its task (RF-TAR-04).
 *
 * Emitted automatically by Tasks\Observers\FollowUpTaskObserver when follow_ups.status
 * changes to "closed", so CloseFollowUp (E9) does not have to fire it (it may: idempotent).
 */
final class FollowUpClosed implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly FollowUp $followUp) {}
}
