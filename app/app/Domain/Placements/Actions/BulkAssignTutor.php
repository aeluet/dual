<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\TutorChange;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * RF-TUT-01/06: assigns one tutor to many placements in a single transaction and sends
 * ONE email per tutor for the whole batch (new tutor: N new students; each previous tutor: N moved).
 */
final class BulkAssignTutor
{
    public function __construct(
        private readonly AssignTutor $assignTutor,
        private readonly NotifyTutorChanges $notifyTutorChanges,
    ) {}

    /**
     * @param  iterable<Placement>  $placements  already authorised by the caller
     * @return list<TutorChange> one entry per placement (changed=false when it already had that tutor)
     */
    public function __invoke(iterable $placements, User $tutor, ?User $by = null): array
    {
        $changes = DB::transaction(function () use ($placements, $tutor, $by): array {
            $changes = [];
            foreach ($placements as $placement) {
                $changes[] = ($this->assignTutor)($placement, $tutor, $by, notify: false);
            }

            return $changes;
        });

        ($this->notifyTutorChanges)($changes);

        return $changes;
    }
}
