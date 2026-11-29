<?php

namespace App\Domain\Planning\Actions;

use App\Domain\FollowUps\Exceptions\FollowUpIsClosed;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Planning\Support\DegreeRecord;
use Illuminate\Support\Facades\DB;

/**
 * IE worked on in a follow-up + degree 1–5 (RF-SEG-02, P-3: per IE, ADR-0018), stored in
 * follow_up_outcomes. Only the IE of the placement's ACTIVE plan (RF-PLA-03).
 *
 * $degrees = [plan_outcome_id => 1..5 | null]; null (or a missing id) = not worked in this
 * follow-up → its row is removed. A closed follow-up must be reopened first (RF-SEG-05).
 * Validation and authorisation (FollowUpPolicy::update) are the caller's job.
 */
final class SaveFollowUpDegrees
{
    /** @param array<int|string, int|string|null> $degrees */
    public function __invoke(FollowUp $followUp, array $degrees): void
    {
        if ($followUp->isClosed()) {
            throw FollowUpIsClosed::make($followUp->sequence);
        }

        $plan = IndividualPlan::query()->where('placement_id', $followUp->placement_id)->first();
        if ($plan === null || $plan->status !== PlanStatus::Active) {
            if (array_filter($degrees, fn ($d) => $d !== null && $d !== '') !== []) {
                throw PlanChangeRejected::notActive();
            }

            return;
        }

        $allowed = self::outcomeIds($plan);
        $wanted = [];
        foreach ($degrees as $id => $degree) {
            if ($degree === null || $degree === '') {
                continue;
            }
            $id = (int) $id;
            $degree = (int) $degree;
            if (! in_array($id, $allowed, true) || $degree < DegreeRecord::MIN || $degree > DegreeRecord::MAX) {
                throw PlanChangeRejected::invalidSelection();
            }
            $wanted[$id] = $degree;
        }

        DB::transaction(function () use ($followUp, $wanted): void {
            FollowUpOutcome::query()
                ->where('follow_up_id', $followUp->id)
                ->whereNotIn('plan_outcome_id', array_keys($wanted) ?: [0])
                ->delete();

            foreach ($wanted as $planOutcomeId => $degree) {
                $row = FollowUpOutcome::query()->firstOrNew(['follow_up_id' => $followUp->id, 'plan_outcome_id' => $planOutcomeId]);
                $row->degree = $degree;
                $row->save();
            }
        });
    }

    /** @return list<int> plan_outcome ids of a plan */
    public static function outcomeIds(IndividualPlan $plan): array
    {
        return PlanOutcome::query()
            ->whereIn('plan_module_id', $plan->modules()->select('plan_modules.id'))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}
