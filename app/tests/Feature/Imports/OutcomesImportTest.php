<?php

use App\Domain\Catalog\Enums\TutorCycleOrigin;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Catalog\Notifications\CatalogChangedNotification;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Models\User;
use Database\Seeders\CycleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Imports;
use Tests\Support\SpreadsheetFactory;

beforeEach(function () {
    Storage::fake('imports');
    $this->seed(CycleSeeder::class);
    $this->wag = Cycle::query()->where('code', 'WAG')->firstOrFail();
});

it('imports the WAG catalogue: 9 modules and 63 IE (7,7,9,5,7,7,9,6,6)', function () {
    $run = Imports::upload(Imports::fixture('IE_Ziklo_WAG.xlsx'), ImportKind::Outcomes, cycle: $this->wag);

    expect($run->summary['actions']['create'])->toBe(72)
        ->and(Module::query()->count())->toBe(0);

    Imports::apply($run);

    $modules = Module::query()->where('cycle_id', $this->wag->id)->withCount('learningOutcomes')->orderBy('number')->get();
    expect($modules)->toHaveCount(9)
        ->and($modules->pluck('learning_outcomes_count')->all())->toBe([7, 7, 9, 5, 7, 7, 9, 6, 6])
        ->and(LearningOutcome::query()->count())->toBe(63);
});

it('re-importing the same file gives 0 changes', function () {
    Imports::apply(Imports::upload(Imports::fixture('IE_Ziklo_WAG.xlsx'), ImportKind::Outcomes, cycle: $this->wag));
    $run = Imports::upload(Imports::fixture('IE_Ziklo_WAG.xlsx'), ImportKind::Outcomes, cycle: $this->wag);

    expect($run->summary['actions'])->toMatchArray(['create' => 0, 'update' => 0, 'deactivate' => 0, 'unchanged' => 72]);
});

it('deactivates (never deletes) the IE that disappear from the file, and reactivates them later', function () {
    $full = [['MODULUAK'], ['MOD 1_LEHENA'], ['IE1. Bat'], ['IE2. Bi'], ['MOD 2_BIGARRENA'], ['IE1. Hiru']];
    Imports::apply(Imports::upload(SpreadsheetFactory::xlsx($full), ImportKind::Outcomes, cycle: $this->wag));

    $reduced = [['MODULUAK'], ['MOD 1_LEHENA'], ['IE1. Bat aldatua']];
    $run = Imports::upload(SpreadsheetFactory::xlsx($reduced), ImportKind::Outcomes, cycle: $this->wag);

    expect($run->summary['actions'])->toMatchArray(['update' => 1, 'unchanged' => 1, 'deactivate' => 3]);
    Imports::apply($run);

    expect(LearningOutcome::query()->count())->toBe(3)
        ->and(LearningOutcome::query()->where('active', true)->pluck('text_eu')->all())->toBe(['Bat aldatua'])
        ->and(Module::query()->where('number', 2)->first()->active)->toBeFalse();

    Imports::apply(Imports::upload(SpreadsheetFactory::xlsx($full), ImportKind::Outcomes, cycle: $this->wag));
    expect(LearningOutcome::query()->where('active', true)->count())->toBe(3)
        ->and(Module::query()->where('active', true)->count())->toBe(2);
});

it('notifies the other tutors of the cycle and the admins when a tutor imports (C-12)', function () {
    Notification::fake();
    $tutor = User::factory()->tutor()->create();
    $colleague = User::factory()->tutor()->create();
    $outsider = User::factory()->tutor()->create();
    $admin = User::factory()->admin()->create();
    $tutor->cycles()->attach($this->wag->id, ['origin' => TutorCycleOrigin::Manual]);
    $colleague->cycles()->attach($this->wag->id, ['origin' => TutorCycleOrigin::Manual]);

    Imports::apply(Imports::upload(Imports::fixture('IE_Ziklo_WAG.xlsx'), ImportKind::Outcomes, $tutor, $this->wag));

    Notification::assertSentTo([$colleague, $admin], CatalogChangedNotification::class);
    Notification::assertNotSentTo([$tutor, $outsider], CatalogChangedNotification::class);
});

it('does not notify when the admin imports', function () {
    Notification::fake();
    $tutor = User::factory()->tutor()->create();
    $tutor->cycles()->attach($this->wag->id, ['origin' => TutorCycleOrigin::Manual]);

    Imports::apply(Imports::upload(Imports::fixture('IE_Ziklo_WAG.xlsx'), ImportKind::Outcomes, cycle: $this->wag));

    Notification::assertNothingSent();
});

it('rows with errors are listed and not applied', function () {
    $run = Imports::upload(SpreadsheetFactory::xlsx([['T'], ['IE1. Umezurtza'], ['MOD 1_A'], ['IE1. Bat']]), ImportKind::Outcomes, cycle: $this->wag);

    expect($run->rows()->where('action', ImportRowAction::Error)->count())->toBe(1);
    Imports::apply($run);
    expect(LearningOutcome::query()->count())->toBe(1);
});
