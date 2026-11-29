<?php

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Planning\Models\PlanTemplate;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Livewire\Planning\Editor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Tests\Support\Planning;

/*
| E11 · plan editor: 2-step wizard (modules → IE) + activities (RF-PLA-01/02), reorder with
| buttons (SC 2.5.7), activation → task done + status (TaskActionCompleted, ComputeStatus),
| snapshots (RF-CAT-05), templates and copies (RF-PLA-06).
*/

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-10-15 10:00')));

function editorSetup(): array
{
    ['cycle' => $cycle, 'modules' => $modules] = Planning::catalogue(2, 2);
    $tutor = Planning::tutorOf($cycle);
    $placement = Planning::placement($tutor, $cycle);

    return [$tutor, $placement, $modules];
}

it('walks the two steps and the activities, then activates the plan (RF-PLA-01/02)', function () {
    [$tutor, $placement, $modules] = editorSetup();
    $planTask = Task::query()->where('placement_id', $placement->id)->where('type', 'plan')->firstOrFail();
    expect($placement->fresh()->status)->toBe(PlacementStatus::PlanPending)
        ->and($planTask->status)->toBe(TaskStatus::Pending);

    $component = Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->assertSee($modules[0]->name)
        ->set('selectedModules', [(string) $modules[0]->id])
        ->call('saveModules')
        ->assertHasNoErrors()
        ->assertSet('step', 2);

    $plan = IndividualPlan::query()->where('placement_id', $placement->id)->firstOrFail();
    $planModule = PlanModule::query()->where('plan_id', $plan->id)->firstOrFail();
    expect($plan->status)->toBe(PlanStatus::Draft)
        ->and($plan->created_by)->toBe($tutor->id)
        ->and($planModule->module_name_snapshot)->toBe($modules[0]->name);

    $outcomeIds = LearningOutcome::query()->where('module_id', $modules[0]->id)->orderBy('number')->pluck('id')->map(fn ($id) => (string) $id)->all();
    $component->set('selectedOutcomes', [$planModule->id => [$outcomeIds[0]]])
        ->call('saveOutcomes')
        ->assertHasNoErrors()
        ->assertSet('step', 3);

    $outcome = PlanOutcome::query()->where('plan_module_id', $planModule->id)->firstOrFail();
    expect($outcome->text_snapshot)->toBe('IE testua 1.1');

    // Activation is refused while the IE has no activity.
    $component->call('askActivate')->assertHasErrors('activation')->assertNotDispatched('dialog-open');

    $component->set("drafts.{$outcome->id}.description", 'Datu-basea diseinatu')
        ->set("drafts.{$outcome->id}.from", '2026-11')
        ->set("drafts.{$outcome->id}.to", '2026-10')
        ->call('addActivity', $outcome->id)
        ->assertHasNoErrors();

    $activity = PlanActivity::query()->where('plan_outcome_id', $outcome->id)->firstOrFail();
    expect($activity->planned_from->toDateString())->toBe('2026-10-01')   // reversed range swapped
        ->and($activity->planned_to->toDateString())->toBe('2026-11-01');

    $component->call('askActivate')->assertHasNoErrors()->assertDispatched('dialog-open', id: 'activate-plan')
        ->call('activate')
        ->assertDispatched('announce');

    expect($plan->fresh()->status)->toBe(PlanStatus::Active)
        ->and($planTask->fresh()->status)->toBe(TaskStatus::Done)
        ->and($planTask->fresh()->source_type)->toBe(IndividualPlan::class)
        ->and($placement->fresh()->status)->toBe(PlacementStatus::InProgress);
});

it('rejects months outside the student periods and empty activities', function () {
    [$tutor, $placement] = editorSetup();
    $plan = Planning::plan($placement, $tutor, active: false);
    $outcome = Planning::outcomes($plan)[0];

    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->set("drafts.{$outcome->id}.description", '')
        ->set("drafts.{$outcome->id}.from", '2030-01')
        ->call('addActivity', $outcome->id)
        ->assertHasErrors(["drafts.{$outcome->id}.description", "drafts.{$outcome->id}.from"]);
});

it('requires at least one module and one IE per module', function () {
    [$tutor, $placement, $modules] = editorSetup();

    $component = Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->set('selectedModules', [])
        ->call('saveModules')
        ->assertHasErrors('selectedModules')
        ->set('selectedModules', [(string) $modules[0]->id, (string) $modules[1]->id])
        ->call('saveModules')
        ->assertSet('step', 2);

    $first = PlanModule::query()->where('module_id', $modules[0]->id)->firstOrFail();
    $component->set('selectedOutcomes', [$first->id => [(string) LearningOutcome::query()->where('module_id', $modules[0]->id)->value('id')]])
        ->call('saveOutcomes')
        ->assertHasErrors('selectedOutcomes')
        ->assertSet('step', 2);
});

it('only offers the modules of the student cycle and refuses foreign or inactive ones (RF-CAT-04)', function () {
    [$tutor, $placement, $modules] = editorSetup();
    ['modules' => $foreign] = Planning::catalogue(1, 1);
    $inactive = Module::factory()->create(['cycle_id' => $placement->cycle_id, 'number' => 999, 'name' => 'ZAHARRA', 'active' => false]);

    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->assertDontSeeHtml('id="f-module-'.$foreign[0]->id.'"')
        ->assertDontSee('ZAHARRA')
        ->set('selectedModules', [(string) $foreign[0]->id])
        ->call('saveModules')
        ->assertHasErrors('selectedModules')
        ->set('selectedModules', [(string) $inactive->id])
        ->call('saveModules')
        ->assertHasErrors('selectedModules');

    expect(PlanModule::query()->count())->toBe(0);
});

it('shows no catalogue to the tutor of the placement who does not have its cycle (RF-CAT-04)', function () {
    ['cycle' => $cycle] = Planning::catalogue(1, 1);
    $tutor = User::factory()->tutor()->create();
    $placement = Planning::placement($tutor, $cycle);

    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->assertSee(__('plan.editor.no_catalog_access'))
        ->set('selectedModules', ['1'])
        ->call('saveModules')
        ->assertForbidden();
});

it('reorders activities with up/down buttons only (SC 2.5.7)', function () {
    [$tutor, $placement] = editorSetup();
    $plan = Planning::plan($placement, $tutor, active: false);
    $outcome = Planning::outcomes($plan)[0];
    $first = PlanActivity::query()->where('plan_outcome_id', $outcome->id)->firstOrFail();

    $component = Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement]);
    foreach (['Bigarrena', 'Hirugarrena'] as $text) {
        $component->set("drafts.{$outcome->id}.description", $text)->call('addActivity', $outcome->id);
    }
    $order = fn () => PlanActivity::query()->where('plan_outcome_id', $outcome->id)->orderBy('position')->pluck('description')->all();
    $third = PlanActivity::query()->where('description', 'Hirugarrena')->firstOrFail();

    $component->call('moveActivity', $third->id, -1);
    expect($order())->toBe([$first->description, 'Hirugarrena', 'Bigarrena']);

    $component->call('moveActivity', $first->id, -1); // already first: no change
    $component->call('moveActivity', $first->id, 1);
    expect($order())->toBe(['Hirugarrena', $first->description, 'Bigarrena']);

    $component->call('editActivity', $third->id)->set('editDescription', 'Lehena orain')->call('updateActivity')->assertHasNoErrors();
    $component->call('askDeleteActivity', $first->id)->assertDispatched('dialog-open', id: 'delete-activity')->call('deleteActivity');
    expect($order())->toBe(['Lehena orain', 'Bigarrena'])
        ->and(PlanActivity::query()->where('plan_outcome_id', $outcome->id)->orderBy('position')->pluck('position')->all())->toBe([1, 2]);
});

it('keeps the snapshots when the catalogue changes (RF-CAT-05)', function () {
    [$tutor, $placement, $modules] = editorSetup();
    $plan = Planning::plan($placement, $tutor);

    $modules[0]->update(['name' => 'IZEN BERRIA']);
    LearningOutcome::query()->where('module_id', $modules[0]->id)->update(['text_eu' => 'Testu berria', 'active' => false]);

    $planModule = PlanModule::query()->where('plan_id', $plan->id)->where('module_id', $modules[0]->id)->firstOrFail();
    expect($planModule->module_name_snapshot)->toBe('MODULUA 1')
        ->and(PlanOutcome::query()->where('plan_module_id', $planModule->id)->pluck('text_snapshot')->all())->toBe(['IE testua 1.1', 'IE testua 1.2']);

    // An IE deactivated in the catalogue stays in the plan and can be kept on a later edit.
    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->call('goToStep', 2)
        ->call('saveOutcomes')
        ->assertHasNoErrors();
    expect(PlanOutcome::query()->where('plan_module_id', $planModule->id)->count())->toBe(2);
});

it('refuses to drop an IE that a follow-up has already graded', function () {
    [$tutor, $placement] = editorSetup();
    $plan = Planning::plan($placement, $tutor);
    $outcomes = Planning::outcomes($plan);
    Planning::closeFollowUp($placement, $tutor, 1, '2026-10-10', [$outcomes[0]->id => 4]);

    $planModule = PlanModule::query()->findOrFail($outcomes[0]->plan_module_id);
    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->call('goToStep', 2)
        ->set("selectedOutcomes.{$planModule->id}", [(string) $outcomes[1]->learning_outcome_id])
        ->call('saveOutcomes')
        ->assertHasErrors('selectedOutcomes');

    expect(PlanOutcome::query()->whereKey($outcomes[0]->id)->exists())->toBeTrue();
});

it('saves a template and applies it to another student of the same cycle (RF-PLA-06)', function () {
    [$tutor, $placement, $modules] = editorSetup();
    $plan = Planning::plan($placement, $tutor, active: false);

    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->set('templateName', 'WAG oinarria')
        ->call('saveTemplate')
        ->assertHasNoErrors();
    $template = PlanTemplate::query()->where('owner_id', $tutor->id)->firstOrFail();
    expect($template->name)->toBe('WAG oinarria')
        ->and($template->payload)->toHaveCount(2)
        ->and($template->payload[0]['outcomes'][0]['activities'][0]['planned_from'])->toBeNull(); // no months in templates

    $other = Planning::placement($tutor, $placement->cycle()->firstOrFail());
    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $other])
        ->assertSee('WAG oinarria')
        ->set('sourceTemplate', (string) $template->id)
        ->call('askApplyTemplate')
        ->assertDispatched('dialog-open', id: 'replace-plan')
        ->call('applySource')
        ->assertHasNoErrors()
        ->assertSet('step', 3);

    $copy = IndividualPlan::query()->where('placement_id', $other->id)->firstOrFail();
    expect(count(Planning::outcomes($copy)))->toBe(4)
        ->and(PlanActivity::query()->whereIn('plan_outcome_id', collect(Planning::outcomes($copy))->pluck('id'))->count())->toBe(4)
        ->and($copy->status)->toBe(PlanStatus::Draft);
});

it('copies the plan of another own student of the same cycle, months included (RF-PLA-06)', function () {
    [$tutor, $placement] = editorSetup();
    Planning::plan($placement, $tutor);
    $other = Planning::placement($tutor, $placement->cycle()->firstOrFail());
    $source = IndividualPlan::query()->where('placement_id', $placement->id)->firstOrFail();

    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $other])
        ->set('sourcePlan', (string) $source->id)
        ->call('askCopyPlan')
        ->call('applySource')
        ->assertHasNoErrors();

    $copy = IndividualPlan::query()->where('placement_id', $other->id)->firstOrFail();
    $activity = PlanActivity::query()->whereIn('plan_outcome_id', collect(Planning::outcomes($copy))->pluck('id'))->firstOrFail();
    expect($activity->planned_from?->toDateString())->toBe('2026-10-01');
});

it('never copies from a placement the tutor cannot see nor from another cycle', function () {
    [$tutor, $placement] = editorSetup();
    $stranger = Planning::tutorOf($placement->cycle()->firstOrFail());
    $foreignPlacement = Planning::placement($stranger, $placement->cycle()->firstOrFail());
    $foreignPlan = Planning::plan($foreignPlacement, $stranger);

    ['cycle' => $otherCycle] = Planning::catalogue(1, 1);
    $tutor->cycles()->attach($otherCycle->id, ['origin' => 'manual']);
    $otherCyclePlacement = Planning::placement($tutor, $otherCycle);
    $otherCyclePlan = Planning::plan($otherCyclePlacement, $tutor);
    $foreignTemplate = PlanTemplate::factory()->create(['owner_id' => $stranger->id, 'cycle_id' => $placement->cycle_id]);

    $component = Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement]);
    foreach ([$foreignPlan->id, $otherCyclePlan->id] as $id) {
        expect(fn () => $component->set('sourcePlan', (string) $id)->call('askCopyPlan'))->toThrow(ModelNotFoundException::class);
    }
    expect(fn () => $component->set('sourceTemplate', (string) $foreignTemplate->id)->call('askApplyTemplate'))->toThrow(ModelNotFoundException::class);
    expect(IndividualPlan::query()->where('placement_id', $placement->id)->exists())->toBeFalse();
});

it('refuses to replace a plan that a follow-up has already graded', function () {
    [$tutor, $placement] = editorSetup();
    $plan = Planning::plan($placement, $tutor);
    Planning::closeFollowUp($placement, $tutor, 1, '2026-10-10', [Planning::outcomes($plan)[0]->id => 3]);
    $template = PlanTemplate::factory()->create(['owner_id' => $tutor->id, 'cycle_id' => $placement->cycle_id, 'payload' => []]);

    Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement])
        ->call('goToStep', 1)
        ->set('sourceTemplate', (string) $template->id)
        ->call('askApplyTemplate')
        ->call('applySource')
        ->assertHasErrors('source');

    expect(count(Planning::outcomes($plan)))->toBe(4);
});
