<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Exceptions\NotATutor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Placements\Support\TutorChange;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * RF-TUT-01/04/05, ADR-08: assigns or changes the tutor of a placement, in one transaction:
 *   1. closes the open history row (to_date = today) and opens a new one;
 *   2. updates placements.tutor_id — the observer recomputes the status and runs
 *      SyncCompleteness, which fires PlacementBecameComplete when the file becomes complete;
 *   3. moves the pending tasks to the new tutor (RF-TUT-04; done/cancelled tasks keep theirs);
 *   4. syncs the auto cycles of the new and the previous tutor (RF-TUT-05).
 * Notifies both tutors unless $notify is false (BulkAssignTutor sends one email per batch).
 */
final class AssignTutor
{
    public function __construct(
        private readonly SyncTutorCycles $syncTutorCycles,
        private readonly NotifyTutorChanges $notifyTutorChanges,
    ) {}

    public function __invoke(Placement $placement, User $tutor, ?User $by = null, bool $notify = true): TutorChange
    {
        if (! $tutor->isTutor()) {
            throw NotATutor::user($tutor->id);
        }

        if ($placement->tutor_id === $tutor->id) {
            return new TutorChange($placement->id, $tutor->id, $tutor->id, false);
        }

        $change = DB::transaction(function () use ($placement, $tutor, $by): TutorChange {
            $today = CarbonImmutable::today();
            $previousId = $placement->tutor_id;

            PlacementTutor::query()
                ->where('placement_id', $placement->id)
                ->whereNull('to_date')
                ->get()
                ->each(function (PlacementTutor $open) use ($today): void {
                    $open->to_date = $today;
                    $open->save();
                });

            PlacementTutor::query()->create([
                'placement_id' => $placement->id,
                'user_id' => $tutor->id,
                'from_date' => $today,
                'assigned_by' => $by?->id,
            ]);

            // Move the pending tasks before saving the placement: PlacementTasksObserver also reassigns
            // them on tutor change, and MySQL reports changed (not matched) rows, so counting afterwards gives 0.
            $moved = Task::query()
                ->where('placement_id', $placement->id)
                ->pending()
                ->where(fn ($q) => $q->whereNull('assignee_id')->orWhere('assignee_id', '!=', $tutor->id))
                ->update(['assignee_id' => $tutor->id]);

            $placement->tutor_id = $tutor->id;
            $placement->save();
            $placement->setRelation('tutor', $tutor);

            ($this->syncTutorCycles)($tutor);
            if ($previousId !== null) {
                $previous = User::query()->find($previousId);
                if ($previous !== null) {
                    ($this->syncTutorCycles)($previous);
                }
            }

            SecurityLog::event('tutor_assigned', [
                'placement_id' => $placement->id,
                'tutor_id' => $tutor->id,
                'previous_tutor_id' => $previousId,
            ]);

            return new TutorChange($placement->id, $previousId, $tutor->id, true, $moved);
        });

        if ($notify) {
            ($this->notifyTutorChanges)([$change]);
        }

        return $change;
    }
}
