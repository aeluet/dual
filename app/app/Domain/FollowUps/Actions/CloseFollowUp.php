<?php

namespace App\Domain\FollowUps\Actions;

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Closes a follow-up (RF-SEG-05). Its task is completed by the existing observer chain
 * (FollowUpTaskObserver → FollowUpClosed → CloseTasksOnDomainEvents, RF-TAR-04).
 * The instructor in force on the date is fixed again at closing time (RF-INS-03).
 * Idempotent on an already closed follow-up. Authorisation (FollowUpPolicy::close) is the caller's.
 */
final class CloseFollowUp
{
    public function __construct(private readonly InstructorOnDate $instructorOnDate) {}

    public function __invoke(FollowUp $followUp, User $by): FollowUp
    {
        if ($followUp->isClosed()) {
            return $followUp;
        }
        if ($followUp->held_on === null || $followUp->type === null) {
            throw new DomainException('A follow-up needs its date and type before it is closed.');
        }

        return DB::transaction(function () use ($followUp, $by): FollowUp {
            $followUp->instructor_id = ($this->instructorOnDate)($followUp->placement_id, $followUp->held_on);
            $followUp->status = FollowUpStatus::Closed;
            $followUp->closed_at = CarbonImmutable::now();
            $followUp->save();

            activity('placements')
                ->performedOn($followUp)
                ->causedBy($by)
                ->withProperties(['placement_id' => $followUp->placement_id, 'sequence' => $followUp->sequence])
                ->event('follow_up_closed')
                ->log('follow_up_closed');

            return $followUp;
        });
    }
}
