<?php

namespace App\Domain\FollowUps\Actions;

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * RF-SEG-05: only its tutor reopens a closed follow-up (FollowUpPolicy::reopen, checked by
 * the caller) and the reopening stays in the history (activity "follow_up_reopened", with who
 * and when). Its task goes back to pending through FollowUpTaskObserver → FollowUpReopened.
 */
final class ReopenFollowUp
{
    public function __invoke(FollowUp $followUp, User $by): FollowUp
    {
        if (! $followUp->isClosed()) {
            throw new DomainException('Only a closed follow-up can be reopened.');
        }

        return DB::transaction(function () use ($followUp, $by): FollowUp {
            $closedAt = $followUp->closed_at;
            $followUp->status = FollowUpStatus::Open;
            $followUp->closed_at = null;
            $followUp->save();

            activity('placements')
                ->performedOn($followUp)
                ->causedBy($by)
                ->withProperties([
                    'placement_id' => $followUp->placement_id,
                    'sequence' => $followUp->sequence,
                    'closed_at' => $closedAt?->toIso8601String(),
                ])
                ->event('follow_up_reopened')
                ->log('follow_up_reopened');

            return $followUp;
        });
    }
}
