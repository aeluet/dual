<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\StatusFacts;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\IndividualPlan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;

/**
 * Pure placement status function (RF-EXP-03, spec §8.3).
 *
 * Priority when several conditions hold (A-4):
 *   baja > cerrado > pendiente_inicio > evaluacion_pendiente > plan_pendiente > en_curso
 *
 * With features.planning = false (Phase 1) there is no plan, so
 * plan_pendiente is skipped and a started placement is en_curso (A-3). With it on (E11),
 * a started placement stays plan_pendiente until its individual plan is active.
 */
final class ComputeStatus
{
    private bool $planningEnabled;

    private int $evaluationPendingDays;

    /** Set once the evaluations table is known to exist (only a positive answer is cached). */
    private static bool $evaluationsTableExists = false;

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

    /**
     * The A-3 data migration (2026_12_11) re-derives statuses before the E13 migration creates
     * `evaluations`; until then no evaluation can exist, so the lookup is skipped.
     */
    private static function evaluationsTableExists(): bool
    {
        return self::$evaluationsTableExists
            || (self::$evaluationsTableExists = Schema::hasTable((new Evaluation)->getTable()));
    }

    /** Calendar-day comparison, independent of time zones. */
    private static function day(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date->format('Y-m-d'), 'UTC') ?: CarbonImmutable::now('UTC');
    }

    /**
     * Facts of a stored placement. E11: planActive = its individual plan is active (only
     * looked up with features.planning on). E13: the final evaluation counts as completed when it
     * is completed or closed (§8.3 "evaluación completada"), and closes the placement when closed.
     */
    public function forPlacement(Placement $placement, ?CarbonInterface $today = null): PlacementStatus
    {
        $evaluation = $placement->exists && self::evaluationsTableExists()
            ? Evaluation::query()->where('placement_id', $placement->id)->value('status')
            : null;
        $evaluation = $evaluation instanceof EvaluationStatus ? $evaluation : EvaluationStatus::tryFrom((string) $evaluation);

        $facts = new StatusFacts(
            startsOn: $placement->starts_on,
            endsOn: $placement->ends_on,
            withdrawn: $placement->withdrawn_on !== null || $placement->status === PlacementStatus::Withdrawn,
            planActive: $this->planningEnabled && $placement->exists && IndividualPlan::query()
                ->where('placement_id', $placement->id)
                ->where('status', PlanStatus::Active->value)
                ->exists(),
            evaluationCompleted: $evaluation === EvaluationStatus::Completed || $evaluation === EvaluationStatus::Closed,
            evaluationClosed: $evaluation === EvaluationStatus::Closed,
        );

        return $this($facts, $today ?? CarbonImmutable::today());
    }
}
