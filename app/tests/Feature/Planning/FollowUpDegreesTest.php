<?php

use App\Domain\FollowUps\Actions\SaveFollowUp;
use App\Domain\FollowUps\Exceptions\FollowUpIsClosed;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\FollowUps\Support\FollowUpData;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Planning\Actions\SaveFollowUpDegrees;
use App\Domain\Planning\CoverageCalculator;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\MatrixBuilder;
use App\Domain\Planning\Models\PlanOutcome;
use App\Livewire\FollowUps\Panel;
use App\Livewire\Planning\PlanTab;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Support\Planning;

/*
| E11 · IE + degree 1–5 in the follow-ups (RF-SEG-02, P-3: per IE, ADR-0019), only the IE of
| the ACTIVE plan (RF-PLA-03); matrix (RF-PLA-04) and coverage (RF-PLA-05) from closed follow-ups.
*/

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-20 10:00')));

function degreeSetup(bool $active = true): array
{
    ['cycle' => $cycle] = Planning::catalogue(2, 2);
    $tutor = Planning::tutorOf($cycle);
    $placement = Planning::placement($tutor, $cycle);
    $plan = Planning::plan($placement, $tutor, $active);

    return [$tutor, $placement, $plan, Planning::outcomes($plan)];
}

it('lists only the active plan IE and stores the degrees on save and close', function () {
    [$tutor, $placement, , $outcomes] = degreeSetup();
    PlanOutcome::factory()->create(['text_snapshot' => 'Beste plan bateko IEa']);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 1)
        ->assertSee('IE testua 1.1')
        ->assertSee('IE testua 2.2')
        ->assertDontSee('Beste plan bateko IEa')
        ->assertSet("degrees.{$outcomes[0]->id}", '')
        ->set("degrees.{$outcomes[0]->id}", '4')
        ->set("degrees.{$outcomes[2]->id}", '2')
        ->call('save')
        ->assertHasNoErrors();

    $followUp = FollowUp::query()->where('placement_id', $placement->id)->where('sequence', 1)->firstOrFail();
    expect(FollowUpOutcome::query()->where('follow_up_id', $followUp->id)->orderBy('plan_outcome_id')->pluck('degree', 'plan_outcome_id')->all())
        ->toBe([$outcomes[0]->id => 4, $outcomes[2]->id => 2]);

    // Un-marking one removes it; closing keeps the rest.
    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 1)
        ->assertSet("degrees.{$outcomes[0]->id}", '4')
        ->set("degrees.{$outcomes[2]->id}", '')
        ->set('held_on', '2026-12-01')
        ->set('type', 'presential')
        ->call('close')
        ->assertHasNoErrors();

    expect(FollowUpOutcome::query()->where('follow_up_id', $followUp->id)->pluck('degree', 'plan_outcome_id')->all())->toBe([$outcomes[0]->id => 4])
        ->and($followUp->fresh()->isClosed())->toBeTrue();
});

it('rejects degrees out of 1–5 and IE that are not in the plan', function () {
    [$tutor, $placement, , $outcomes] = degreeSetup();
    $foreign = PlanOutcome::factory()->create();

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 1)
        ->set("degrees.{$outcomes[0]->id}", '7')
        ->call('save')
        ->assertHasErrors("degrees.{$outcomes[0]->id}");

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 1)
        ->set("degrees.{$foreign->id}", '3')
        ->call('save')
        ->assertHasErrors('degrees');

    expect(FollowUpOutcome::query()->count())->toBe(0);
});

it('shows no IE while the plan is a draft and refuses degrees then (RF-PLA-03)', function () {
    [$tutor, $placement, , $outcomes] = degreeSetup(active: false);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 1)
        ->assertSee(__('follow_ups.outcomes.empty'))
        ->assertDontSee('IE testua 1.1');

    $followUp = FollowUp::query()->where('placement_id', $placement->id)->where('sequence', 1)->firstOrFail();
    expect(fn () => app(SaveFollowUpDegrees::class)($followUp, [$outcomes[0]->id => 3]))->toThrow(PlanChangeRejected::class);
    app(SaveFollowUpDegrees::class)($followUp, [$outcomes[0]->id => null]); // nothing to save: fine
});

it('never writes degrees on a closed follow-up (RF-SEG-05)', function () {
    [$tutor, $placement, , $outcomes] = degreeSetup();
    $followUp = Planning::closeFollowUp($placement, $tutor, 1, '2026-10-10', [$outcomes[0]->id => 3]);

    expect(fn () => app(SaveFollowUpDegrees::class)($followUp, [$outcomes[0]->id => 5]))->toThrow(FollowUpIsClosed::class);
});

it('fills the matrix with the closed follow-ups only, by month', function () {
    [$tutor, $placement, $plan, $outcomes] = degreeSetup();
    Planning::closeFollowUp($placement, $tutor, 1, '2026-10-10', [$outcomes[0]->id => 2]);
    Planning::closeFollowUp($placement, $tutor, 2, '2026-12-05', [$outcomes[0]->id => 4, $outcomes[1]->id => 5]);
    // An open draft with a degree does not count.
    $draft = FollowUp::query()->where('placement_id', $placement->id)->where('sequence', 3)->firstOrFail();
    app(SaveFollowUp::class)($draft, new FollowUpData(CarbonImmutable::parse('2026-12-15'), null));
    app(SaveFollowUpDegrees::class)($draft, [$outcomes[2]->id => 1]);

    $matrix = app(MatrixBuilder::class)->forPlan($plan);
    $row = $matrix->modules[0]->outcomes[0];

    expect(array_map(fn ($m) => $m->key, $matrix->months))->toBe(['2026-09', '2026-10', '2026-11', '2026-12', '2027-01', '2027-02'])
        ->and($row->degrees['2026-10'])->toBe(2)
        ->and($row->degrees['2026-12'])->toBe(4)
        ->and($row->latestDegree)->toBe(4)
        ->and($matrix->modules[1]->outcomes[0]->degrees['2026-12'])->toBeNull()
        ->and($row->activities[0]->planned['2026-10'])->toBeTrue();

    $coverage = app(CoverageCalculator::class)->forPlan($plan);
    expect($coverage->worked)->toBe(2)->and($coverage->total)->toBe(4)->and($coverage->percent)->toBe(50);
});

it('uses the real periods for the matrix columns when the placement has them', function () {
    [$tutor, $placement, $plan] = degreeSetup();
    PlacementPeriod::factory()->create(['placement_id' => $placement->id, 'starts_on' => '2026-11-03', 'ends_on' => '2026-12-19']);

    // Columns = months of the periods, not of the placement dates (activity months add none).
    expect(array_map(fn ($m) => $m->key, app(MatrixBuilder::class)->forPlan($plan)->months))->toBe(['2026-11', '2026-12']);
});

it('warns in the 3/3 form and in the Plan tab while IE are still unworked (RF-PLA-05)', function () {
    [$tutor, $placement, , $outcomes] = degreeSetup();
    Planning::closeFollowUp($placement, $tutor, 1, '2026-10-10', [$outcomes[0]->id => 3]);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 3)
        ->assertSee(__('plan.coverage.warning_final'))
        ->assertSee(__('plan.degree_block.unworked'));

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 2)
        ->assertDontSee(__('plan.coverage.warning_final'));

    Livewire::actingAs($tutor)->test(PlanTab::class, ['placement' => $placement])
        ->assertSee(__('plan.coverage.warning'))
        ->assertSeeHtml('data-plan-matrix');

    $all = [];
    foreach ($outcomes as $o) {
        $all[$o->id] = 4;
    }
    Planning::closeFollowUp($placement, $tutor, 2, '2026-11-10', $all);
    Livewire::actingAs($tutor)->test(PlanTab::class, ['placement' => $placement])
        ->assertDontSee(__('plan.coverage.warning'))
        ->assertSee(__('plan.coverage.summary', ['worked' => 4, 'total' => 4, 'percent' => 100]));
});
