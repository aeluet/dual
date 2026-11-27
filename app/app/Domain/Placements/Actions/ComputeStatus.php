<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\StatusFacts;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Pure placement status function (RF-EXP-03, spec §8.3).
 *
 * Priority when several conditions hold (A-4):
 *   baja > cerrado > pendiente_inicio > evaluacion_pendiente > plan_pendiente > en_curso
 *
 * With features.planning = false (Phase 1) there is no plan, so
 * plan_pendiente is skipped and a started placement is en_curso (A-3).
 */
final class ComputeStatus
{
    private bool $planningEnabled;

    private int $evaluationPendingDays;

    public function __construct(?bool $planningEnabled = null, ?int $evaluationPendingDays = null)
    {
        $this->planningEnabled = $planningEnabled ?? (bool) config('dual.features.planning', false);
        $this->evaluationPendingDays = $evaluationPendingDays ?? (int) config('dual.evaluation_pending_days', 15);
    }

    public function __invoke(StatusFacts $facts, CarbonInterface $today): PlacementStatus
    {
        $today = self::day($today);

        if ($facts->withdrawn) {
            return PlacementStatus::Withdrawn;
        }

        if ($facts->evaluationClosed) {
            return PlacementStatus::Closed;
        }

        if ($facts->startsOn === null || $today->lt(self::day($facts->startsOn))) {
            return PlacementStatus::PendingStart;
        }

        if (! $facts->evaluationCompleted && $facts->endsOn !== null
            && $today->diffInDays(self::day($facts->endsOn), false) <= $this->evaluationPendingDays) {
            return PlacementStatus::EvaluationPending;
        }

        if ($this->planningEnabled && ! $facts->planActive) {
            return PlacementStatus::PlanPending;
        }

        return PlacementStatus::InProgress;
    }

    /** Calendar-day comparison, independent of time zones. */
    private static function day(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date->format('Y-m-d'), 'UTC') ?: CarbonImmutable::now('UTC');
    }

    /**
     * Phase 1: there are no plans or evaluations yet; E11/E13 extend StatusFacts here.
     */
    public function forPlacement(Placement $placement, ?CarbonInterface $today = null): PlacementStatus
    {
        $facts = new StatusFacts(
            startsOn: $placement->starts_on,
            endsOn: $placement->ends_on,
            withdrawn: $placement->withdrawn_on !== null || $placement->status === PlacementStatus::Withdrawn,
        );

        return $this($facts, $today ?? CarbonImmutable::today());
    }
}
