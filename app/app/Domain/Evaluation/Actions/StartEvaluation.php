<?php

namespace App\Domain\Evaluation\Actions;

use App\Domain\Evaluation\Exceptions\EvaluationNeedsActivePlan;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Models\IndividualPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Opens the final evaluation of a placement as a draft (RF-EVA-01, RF-EVA-06), or returns the
 * existing one. The modules come from the ACTIVE individual plan (RF-EVA-02, RF-PLA-03).
 * Idempotent. Authorisation (EvaluationPolicy::create / update) is the caller's job.
 */
final class StartEvaluation
{
    public function __construct(private readonly SyncEvaluationRows $sync) {}

    public function __invoke(Placement $placement, User $by): Evaluation
    {
        $plan = self::activePlan($placement);
        $existing = Evaluation::query()->where('placement_id', $placement->id)->first();

        if ($existing !== null) {
            if ($plan !== null) {
                ($this->sync)($existing, $plan);
            }

            return $existing;
        }

        if ($plan === null) {
            throw EvaluationNeedsActivePlan::make($placement->id);
        }

        return DB::transaction(function () use ($placement, $plan, $by): Evaluation {
            $evaluation = new Evaluation(['placement_id' => $placement->id, 'tutor_id' => $placement->tutor_id]);
            $evaluation->save();
            ($this->sync)($evaluation, $plan);

            activity('placements')
                ->performedOn($evaluation)
                ->causedBy($by)
                ->withProperties(['placement_id' => $placement->id])
                ->event('evaluation_started')
                ->log('evaluation_started');

            return $evaluation;
        });
    }

    public static function activePlan(Placement $placement): ?IndividualPlan
    {
        $plan = IndividualPlan::query()->where('placement_id', $placement->id)->with('modules')->first();

        return $plan !== null && $plan->isActive() ? $plan : null;
    }
}
