<?php

namespace App\Domain\Evaluation\Actions;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Exceptions\EvaluationIncomplete;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Events\TaskActionCompleted;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * draft → completed (RF-EVA-06). Needs every plan module and competency graded, the date and the
 * global appreciation (RF-EVA-02…05); the computed grades were stored by SaveEvaluation.
 *
 * Completing re-derives the placement status (§8.3: no longer evaluacion_pendiente) and completes
 * the evaluation task (TaskActionCompleted, RF-TAR-04). Idempotent on a completed evaluation.
 * Authorisation (EvaluationPolicy::complete) is the caller's job.
 */
final class CompleteEvaluation
{
    public function __invoke(Evaluation $evaluation, User $by): Evaluation
    {
        if ($evaluation->status === EvaluationStatus::Completed) {
            return $evaluation;
        }

        $missing = self::missingFor($evaluation);
        if ($missing !== []) {
            throw new EvaluationIncomplete($missing);
        }

        return DB::transaction(function () use ($evaluation, $by): Evaluation {
            $evaluation->status = EvaluationStatus::Completed; // the model guard refuses closed → completed
            $evaluation->save();

            activity('placements')
                ->performedOn($evaluation)
                ->causedBy($by)
                ->withProperties(['placement_id' => $evaluation->placement_id])
                ->event('evaluation_completed')
                ->log('evaluation_completed');

            $placement = $evaluation->placement()->firstOrFail();
            $placement->save(); // PlacementObserver re-derives the status (ComputeStatus, §8.3)

            TaskActionCompleted::dispatch($placement, TaskType::Evaluation, null, $evaluation);

            return $evaluation;
        });
    }

    /**
     * What is still missing to complete it, as keys under lang evaluation.missing.
     *
     * @param  Collection<int, EvaluationModuleGrade>|null  $modules  unsaved rows (SaveEvaluation) or null to load them
     * @param  Collection<int, EvaluationCompetencyGrade>|null  $competencies
     * @return list<string>
     */
    public static function missingFor(Evaluation $evaluation, ?Collection $modules = null, ?Collection $competencies = null): array
    {
        $modules ??= EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->get();
        $competencies ??= EvaluationCompetencyGrade::query()->where('evaluation_id', $evaluation->id)->get();

        $missing = [];
        if ($modules->isEmpty()) {
            $missing[] = 'modules';
        } elseif ($modules->contains(fn (EvaluationModuleGrade $m): bool => $m->outcome_grade === null)) {
            $missing[] = 'outcome_grades';
        }
        if ($competencies->isEmpty() || $competencies->contains(fn (EvaluationCompetencyGrade $c): bool => $c->grade === null)) {
            $missing[] = 'competency_grades';
        }
        if ($evaluation->global_comment === null || trim($evaluation->global_comment) === '') {
            $missing[] = 'global_comment';
        }
        if ($evaluation->evaluated_on === null) {
            $missing[] = 'evaluated_on';
        }

        return $missing;
    }
}
