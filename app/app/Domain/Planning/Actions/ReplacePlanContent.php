<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Planning\Support\PlanPayload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the whole content of a plan with a PlanPayload (template or copy, RF-PLA-06).
 * Only ACTIVE catalogue modules/IE of the placement's cycle are taken, with fresh snapshots
 * (RF-CAT-04/05); the rest are skipped and counted. Refused once a follow-up has graded the plan.
 *
 * @see PlanPayload for the payload shape
 */
final class ReplacePlanContent
{
    /**
     * @param  array<int, mixed>  $payload
     * @return int number of modules/IE skipped (no longer in the catalogue of the cycle)
     */
    public function __invoke(IndividualPlan $plan, array $payload): int
    {
        $graded = FollowUpOutcome::query()
            ->whereIn('plan_outcome_id', PlanOutcome::query()->select('plan_outcomes.id')
                ->join('plan_modules', 'plan_modules.id', '=', 'plan_outcomes.plan_module_id')
                ->where('plan_modules.plan_id', $plan->id))
            ->exists();
        // E13: same once the final evaluation has graded a module of the plan.
        $evaluated = EvaluationModuleGrade::query()
            ->whereIn('plan_module_id', PlanModule::query()->select('id')->where('plan_id', $plan->id))
            ->get();
        if ($graded || $evaluated->contains(fn (EvaluationModuleGrade $g): bool => $g->outcome_grade !== null)) {
            throw PlanChangeRejected::alreadyGraded();
        }

        $cycleId = (int) $plan->placement()->value('cycle_id');

        return DB::transaction(function () use ($plan, $payload, $cycleId, $evaluated): int {
            $evaluated->each(fn (EvaluationModuleGrade $g) => $g->delete()); // empty draft rows (FK restrict)
            PlanModule::query()->where('plan_id', $plan->id)->delete();

            $skipped = 0;
            foreach ($payload as $moduleData) {
                $module = is_array($moduleData)
                    ? Module::query()->whereKey((int) ($moduleData['module_id'] ?? 0))->where('cycle_id', $cycleId)->where('active', true)->first()
                    : null;
                if ($module === null) {
                    $skipped++;

                    continue;
                }
                $planModule = PlanModule::query()->firstOrCreate(
                    ['plan_id' => $plan->id, 'module_id' => $module->id],
                    ['module_number_snapshot' => $module->number, 'module_name_snapshot' => $module->name, 'position' => $module->number],
                );

                foreach ((array) ($moduleData['outcomes'] ?? []) as $outcomeData) {
                    $outcome = is_array($outcomeData)
                        ? LearningOutcome::query()->whereKey((int) ($outcomeData['learning_outcome_id'] ?? 0))->where('module_id', $module->id)->where('active', true)->first()
                        : null;
                    if ($outcome === null) {
                        $skipped++;

                        continue;
                    }
                    $planOutcome = PlanOutcome::query()->firstOrCreate(
                        ['plan_module_id' => $planModule->id, 'learning_outcome_id' => $outcome->id],
                        ['number_snapshot' => $outcome->number, 'text_snapshot' => $outcome->text_eu, 'position' => $outcome->number],
                    );

                    $position = 0;
                    foreach ((array) ($outcomeData['activities'] ?? []) as $activity) {
                        $description = is_array($activity) ? trim((string) ($activity['description'] ?? '')) : '';
                        if ($description === '') {
                            continue;
                        }
                        PlanActivity::query()->create([
                            'plan_outcome_id' => $planOutcome->id,
                            'description' => mb_substr($description, 0, 2000),
                            'planned_from' => self::month($activity['planned_from'] ?? null),
                            'planned_to' => self::month($activity['planned_to'] ?? null),
                            'position' => ++$position,
                        ]);
                    }
                }
            }

            return $skipped;
        });
    }

    private static function month(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m', $value) ?: null;
    }
}
