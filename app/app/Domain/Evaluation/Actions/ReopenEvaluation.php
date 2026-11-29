<?php

namespace App\Domain\Evaluation\Actions;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Tasks\Actions\CompleteTask;
use App\Domain\Tasks\Enums\TaskType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * completed → draft, to correct an evaluation before the ficha is signed (RF-EVA-06).
 * The placement status is re-derived and the evaluation task goes back to pending.
 * A closed evaluation is never reopened (the model guard throws). Idempotent on a draft.
 * Authorisation (EvaluationPolicy::reopen) is the caller's job.
 */
final class ReopenEvaluation
{
    public function __construct(private readonly CompleteTask $tasks) {}

    public function __invoke(Evaluation $evaluation, User $by): Evaluation
    {
        if ($evaluation->status === EvaluationStatus::Draft) {
            return $evaluation;
        }

        return DB::transaction(function () use ($evaluation, $by): Evaluation {
            $evaluation->status = EvaluationStatus::Draft;
            $evaluation->save();

            activity('placements')
                ->performedOn($evaluation)
                ->causedBy($by)
                ->withProperties(['placement_id' => $evaluation->placement_id])
                ->event('evaluation_reopened')
                ->log('evaluation_reopened');

            $placement = $evaluation->placement()->firstOrFail();
            $placement->save();
            $this->tasks->reopen($placement, TaskType::Evaluation);

            return $evaluation;
        });
    }
}
