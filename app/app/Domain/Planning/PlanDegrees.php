<?php

namespace App\Domain\Planning;

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Support\DegreeRecord;
use Carbon\CarbonImmutable;

/**
 * The degrees 1–5 recorded for the IE of a plan (P-3: per IE). Only CLOSED follow-ups count:
 * a draft can still change, so it feeds neither the matrix nor the coverage (ADR-0018).
 */
final class PlanDegrees
{
    /** @return list<DegreeRecord> */
    public function forPlan(IndividualPlan $plan, ?int $exceptSequence = null): array
    {
        $rows = FollowUpOutcome::query()
            ->join('follow_ups', 'follow_ups.id', '=', 'follow_up_outcomes.follow_up_id')
            ->join('plan_outcomes', 'plan_outcomes.id', '=', 'follow_up_outcomes.plan_outcome_id')
            ->join('plan_modules', 'plan_modules.id', '=', 'plan_outcomes.plan_module_id')
            ->where('plan_modules.plan_id', $plan->id)
            ->where('follow_ups.placement_id', $plan->placement_id)
            ->where('follow_ups.status', FollowUpStatus::Closed->value)
            ->whereNotNull('follow_ups.held_on')
            ->when($exceptSequence !== null, fn ($q) => $q->where('follow_ups.sequence', '!=', $exceptSequence))
            ->orderBy('follow_ups.held_on')
            ->get(['follow_up_outcomes.plan_outcome_id', 'follow_up_outcomes.degree', 'follow_ups.held_on', 'follow_ups.sequence']);

        $records = [];
        foreach ($rows as $row) {
            $degree = (int) $row->degree;
            if ($degree < DegreeRecord::MIN || $degree > DegreeRecord::MAX) {
                continue;
            }
            $records[] = new DegreeRecord(
                (int) $row->plan_outcome_id,
                CarbonImmutable::parse((string) $row->getAttribute('held_on')),
                $degree,
                (int) $row->getAttribute('sequence'),
            );
        }

        return $records;
    }
}
