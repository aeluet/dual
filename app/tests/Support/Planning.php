<?php

namespace Tests\Support;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\FollowUps\Actions\CloseFollowUp;
use App\Domain\FollowUps\Actions\SaveFollowUp;
use App\Domain\FollowUps\Enums\FollowUpType;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Support\FollowUpData;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Actions\ActivatePlan;
use App\Domain\Planning\Actions\SaveFollowUpDegrees;
use App\Domain\Planning\Actions\SavePlanActivity;
use App\Domain\Planning\Actions\StartPlan;
use App\Domain\Planning\Actions\SyncPlanModules;
use App\Domain\Planning\Actions\SyncPlanOutcomes;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * E11 test helpers: a cycle catalogue, a tutor of that cycle, and plans built through the
 * real domain actions.
 */
final class Planning
{
    /**
     * A cycle with $modules modules of $outcomes IE each (numbers 1..n).
     *
     * @return array{cycle: Cycle, modules: list<Module>}
     */
    public static function catalogue(int $modules = 2, int $outcomes = 2, ?Cycle $cycle = null): array
    {
        $cycle ??= Cycle::factory()->create();
        $list = [];
        for ($m = 1; $m <= $modules; $m++) {
            $module = Module::factory()->create(['cycle_id' => $cycle->id, 'number' => 480 + $m, 'name' => 'MODULUA '.$m]);
            for ($o = 1; $o <= $outcomes; $o++) {
                LearningOutcome::factory()->create(['module_id' => $module->id, 'number' => $o, 'text_eu' => "IE testua {$m}.{$o}"]);
            }
            $list[] = $module;
        }

        return ['cycle' => $cycle, 'modules' => $list];
    }

    public static function tutorOf(Cycle $cycle): User
    {
        $tutor = User::factory()->tutor()->create();
        $tutor->cycles()->attach($cycle->id, ['origin' => 'manual']);

        return $tutor;
    }

    public static function placement(User $tutor, Cycle $cycle, string $start = '2026-09-01', string $end = '2027-02-28'): Placement
    {
        return Placement::factory()->tutoredBy($tutor)->create(['cycle_id' => $cycle->id, 'starts_on' => $start, 'ends_on' => $end]);
    }

    /** A plan with every module/IE of the catalogue and one activity per IE; active if asked. */
    public static function plan(Placement $placement, User $tutor, bool $active = true): IndividualPlan
    {
        $plan = app(StartPlan::class)($placement, $tutor);
        $modules = Module::query()->where('cycle_id', $placement->cycle_id)->orderBy('number')->pluck('id')->all();
        app(SyncPlanModules::class)($plan, $modules);

        $selection = [];
        foreach (PlanModule::query()->where('plan_id', $plan->id)->get() as $planModule) {
            $selection[$planModule->id] = LearningOutcome::query()->where('module_id', $planModule->module_id)->pluck('id')->all();
        }
        app(SyncPlanOutcomes::class)($plan, $selection);

        foreach (self::outcomes($plan) as $outcome) {
            app(SavePlanActivity::class)($outcome, 'Eginkizuna '.$outcome->number_snapshot, CarbonImmutable::parse('2026-10-01'), CarbonImmutable::parse('2026-11-01'));
        }

        if ($active) {
            app(ActivatePlan::class)($plan, $tutor);
        }

        return $plan->refresh();
    }

    /** @return list<PlanOutcome> */
    public static function outcomes(IndividualPlan $plan): array
    {
        return PlanOutcome::query()
            ->whereIn('plan_module_id', PlanModule::query()->select('id')->where('plan_id', $plan->id))
            ->orderBy('id')->get()->all();
    }

    /** Fills, grades and closes follow-up $sequence. @param array<int, int> $degrees plan_outcome_id => degree */
    public static function closeFollowUp(Placement $placement, User $tutor, int $sequence, string $heldOn, array $degrees): FollowUp
    {
        $followUp = FollowUp::query()->where('placement_id', $placement->id)->where('sequence', $sequence)->firstOrFail();
        app(SaveFollowUp::class)($followUp, new FollowUpData(CarbonImmutable::parse($heldOn), FollowUpType::Presential));
        app(SaveFollowUpDegrees::class)($followUp, $degrees);

        return app(CloseFollowUp::class)($followUp->refresh(), $tutor);
    }
}
