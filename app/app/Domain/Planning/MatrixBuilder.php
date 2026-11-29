<?php

namespace App\Domain\Planning;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Planning\Support\DegreeRecord;
use App\Domain\Planning\Support\MatrixActivityRow;
use App\Domain\Planning\Support\MatrixModuleRow;
use App\Domain\Planning\Support\MatrixMonth;
use App\Domain\Planning\Support\MatrixOutcomeRow;
use App\Domain\Planning\Support\PlanMatrix;
use Carbon\CarbonImmutable;

/**
 * Builds the planning matrix of a plan (RF-PLA-04): rows module / IE / activity, columns =
 * the months of the student's REAL periods (placement_periods; the placement dates when it
 * has none). Each IE cell holds the degree 1–5 of the closed follow-up held that month
 * (P-3: per IE; the latest one wins when two fall in the same month). A follow-up held
 * outside the periods adds its own month so no degree is lost. Activity cells mark the
 * planned months.
 *
 *   app(MatrixBuilder::class)->forPlan($plan): PlanMatrix      // loads everything (2 queries + relations)
 *   (new MatrixBuilder)->build($ranges, $modules, $degrees)     // pure, unit-tested
 *
 * Authorisation is the caller's job (IndividualPlanPolicy::view).
 */
final class MatrixBuilder
{
    public function __construct(private readonly ?PlanDegrees $degrees = null) {}

    public function forPlan(IndividualPlan $plan): PlanMatrix
    {
        $plan->loadMissing(['placement', 'modules.outcomes.activities']);

        return $this->build($this->rangesFor($plan->placement), $plan->modules, ($this->degrees ?? new PlanDegrees)->forPlan($plan));
    }

    /**
     * The month columns of a placement without a plan (e.g. the planned-month selects).
     *
     * @return list<MatrixMonth>
     */
    public function monthsFor(Placement $placement): array
    {
        return $this->build($this->rangesFor($placement), [], [])->months;
    }

    /**
     * Real periods of the placement, or its start/end dates when it has none.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function rangesFor(Placement $placement): array
    {
        $ranges = [];
        foreach (PlacementPeriod::query()->where('placement_id', $placement->id)->orderBy('starts_on')->get(['starts_on', 'ends_on']) as $period) {
            $ranges[] = [$period->starts_on, $period->ends_on];
        }

        if ($ranges === [] && $placement->starts_on !== null && $placement->ends_on !== null) {
            $ranges = [[$placement->starts_on, $placement->ends_on]];
        }

        return $ranges;
    }

    /**
     * @param  list<array{0: CarbonImmutable, 1: CarbonImmutable}>  $ranges  periods [starts_on, ends_on]
     * @param  iterable<PlanModule>  $modules  with outcomes.activities loaded, in display order
     * @param  list<DegreeRecord>  $degrees
     */
    public function build(array $ranges, iterable $modules, array $degrees): PlanMatrix
    {
        $outcomeIds = [];
        foreach ($modules as $module) {
            foreach ($module->outcomes as $outcome) {
                $outcomeIds[$outcome->id] = true;
            }
        }

        // Latest degree per (IE, month): sort by date, then sequence; later ones overwrite.
        usort($degrees, fn (DegreeRecord $a, DegreeRecord $b): int => [$a->heldOn->format('Y-m-d'), $a->sequence] <=> [$b->heldOn->format('Y-m-d'), $b->sequence]);
        $byOutcome = [];
        $monthKeys = [];
        foreach ($degrees as $record) {
            if (! isset($outcomeIds[$record->planOutcomeId])) {
                continue; // RF-PLA-03: only the IE of this plan
            }
            $key = $record->heldOn->format('Y-m');
            $byOutcome[$record->planOutcomeId][$key] = $record->degree;
            $monthKeys[$key] = true;
        }

        foreach ($ranges as [$from, $to]) {
            if ($to->lt($from)) {
                [$from, $to] = [$to, $from];
            }
            for ($m = $from->startOfMonth(); $m->lte($to); $m = $m->addMonthNoOverflow()) {
                $monthKeys[$m->format('Y-m')] = true;
            }
        }

        $keys = array_keys($monthKeys);
        sort($keys);
        $months = array_map(fn (string $key): MatrixMonth => new MatrixMonth(CarbonImmutable::createFromFormat('!Y-m', $key) ?: CarbonImmutable::now()), $keys);

        $rows = [];
        foreach ($modules as $module) {
            $outcomeRows = [];
            /** @var PlanOutcome $outcome */
            foreach ($module->outcomes as $outcome) {
                $cells = [];
                foreach ($keys as $key) {
                    $cells[$key] = $byOutcome[$outcome->id][$key] ?? null;
                }
                $graded = array_values(array_filter($cells, fn (?int $d): bool => $d !== null));

                $outcomeRows[] = new MatrixOutcomeRow(
                    planOutcomeId: $outcome->id,
                    number: $outcome->number_snapshot,
                    text: $outcome->text_snapshot,
                    degrees: $cells,
                    latestDegree: $graded !== [] ? $graded[count($graded) - 1] : null,
                    activities: array_values(array_map(fn (PlanActivity $a): MatrixActivityRow => $this->activityRow($a, $keys), $outcome->activities->all())),
                );
            }

            $rows[] = new MatrixModuleRow($module->id, $module->module_number_snapshot, $module->module_name_snapshot, $outcomeRows);
        }

        return new PlanMatrix($months, $rows);
    }

    /** @param list<string> $keys */
    private function activityRow(PlanActivity $activity, array $keys): MatrixActivityRow
    {
        $from = $activity->planned_from?->format('Y-m');
        $to = $activity->planned_to?->format('Y-m');
        $from ??= $to;
        $to ??= $from;
        if ($from !== null && $to !== null && $to < $from) {
            [$from, $to] = [$to, $from];
        }

        $planned = [];
        foreach ($keys as $key) {
            $planned[$key] = $from !== null && $key >= $from && $key <= $to;
        }

        return new MatrixActivityRow($activity->id, $activity->description, $activity->planned_from, $activity->planned_to, $planned);
    }
}
