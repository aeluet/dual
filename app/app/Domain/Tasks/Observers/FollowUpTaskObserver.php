<?php

namespace App\Domain\Tasks\Observers;

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Events\FollowUpClosed;
use App\Domain\FollowUps\Events\FollowUpReopened;
use App\Domain\FollowUps\Models\FollowUp;

/**
 * Emits FollowUpClosed / FollowUpReopened on status transitions, whoever saves the follow-up
 * (CloseFollowUp / ReopenFollowUp in E9). Registered by WorkflowServiceProvider.
 */
final class FollowUpTaskObserver
{
    public function updated(FollowUp $followUp): void
    {
        if (! $followUp->wasChanged('status')) {
            return;
        }

        if ($followUp->status === FollowUpStatus::Closed) {
            FollowUpClosed::dispatch($followUp);
        } elseif ($followUp->getOriginal('status') === FollowUpStatus::Closed) {
            FollowUpReopened::dispatch($followUp);
        }
    }
}
