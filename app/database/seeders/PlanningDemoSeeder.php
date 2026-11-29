<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\FollowUps\Actions\CloseFollowUp;
use App\Domain\FollowUps\Actions\SaveFollowUp;
use App\Domain\FollowUps\Enums\FollowUpAttendee;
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
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * E11 demo data, LOCAL ONLY (E2eSeeder): a small WAG catalogue (2 modules × 3 IE, when the
 * cycle has none) and an ACTIVE plan for the given placement with activities, plus its
 * follow-up 2/3 closed with degrees (1/3 stays open for the E12 suite), so the matrix, the coverage and the student view have data.
 */
class PlanningDemoSeeder extends Seeder
{
    private const CATALOGUE = [
        485 => ['WEB BEZEROAREN GARAPENA', [
            1 => 'Nabigatzaileetan exekutatzen diren programak idazten ditu, lengoaiaren sintaxia aztertuz.',
            2 => 'Objektu predefinituak erabiliz programak idazten ditu.',
            3 => 'Dokumentuaren objektu-eredua erabiliz interfazeak garatzen ditu.',
        ]],
        487 => ['WEB ZERBITZARIAREN GARAPENA', [
            1 => 'Zerbitzariko kodea idazten du eta datu-baseetara konektatzen da.',
            2 => 'Web aplikazioetan saioak eta segurtasuna kudeatzen ditu.',
            3 => 'Web zerbitzuak sortzen eta erabiltzen ditu.',
        ]],
    ];

    public function run(?Placement $placement = null, ?User $tutor = null): void
    {
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            throw new RuntimeException('PlanningDemoSeeder only runs in the local environment.');
        }

        $wag = Cycle::query()->where('code', 'WAG')->firstOrFail();
        if (! Module::query()->where('cycle_id', $wag->id)->exists()) {
            foreach (self::CATALOGUE as $number => [$name, $outcomes]) {
                $module = Module::query()->create(['cycle_id' => $wag->id, 'number' => $number, 'name' => $name, 'active' => true]);
                foreach ($outcomes as $n => $text) {
                    LearningOutcome::query()->create(['module_id' => $module->id, 'number' => $n, 'text_eu' => $text, 'active' => true]);
                }
            }
        }

        if ($placement === null || $tutor === null) {
            return;
        }

        $plan = app(StartPlan::class)($placement, $tutor);
        app(SyncPlanModules::class)($plan, Module::query()->where('cycle_id', $wag->id)->pluck('id')->all());
        $selection = [];
        foreach (PlanModule::query()->where('plan_id', $plan->id)->get() as $planModule) {
            $selection[$planModule->id] = LearningOutcome::query()->where('module_id', $planModule->module_id)->where('number', '<=', 2)->pluck('id')->all();
        }
        app(SyncPlanOutcomes::class)($plan, $selection);

        $start = ($placement->starts_on ?? CarbonImmutable::today())->startOfMonth();
        $outcomes = PlanOutcome::query()->whereIn('plan_module_id', array_keys($selection))->orderBy('id')->get();
        foreach ($outcomes as $i => $outcome) {
            app(SavePlanActivity::class)($outcome, 'Eginkizuna: '.mb_strimwidth($outcome->text_snapshot, 0, 40, '…'), $start->addMonths($i), $start->addMonths($i + 1));
        }
        app(ActivatePlan::class)($plan, $tutor);

        $followUp = FollowUp::query()->where('placement_id', $placement->id)->where('sequence', 2)->firstOrFail();
        if (! $followUp->isClosed()) {
            app(SaveFollowUp::class)($followUp, new FollowUpData(
                heldOn: CarbonImmutable::today()->subDays(10),
                type: FollowUpType::VideoCall,
                attendees: [FollowUpAttendee::Student, FollowUpAttendee::Instructor],
                observations: 'Plana berrikusi da.',
            ));
            app(SaveFollowUpDegrees::class)($followUp->refresh(), [$outcomes[0]->id => 4, $outcomes[1]->id => 2]);
            app(CloseFollowUp::class)($followUp->refresh(), $tutor);
        }
    }
}
