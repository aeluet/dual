<?php

use App\Domain\Catalog\Enums\TutorCycleOrigin;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Livewire\Admin\Imports\Preview;
use App\Livewire\Admin\Imports\Upload;
use App\Livewire\Catalog\ImportOutcomes;
use App\Livewire\Catalog\Index as CatalogIndex;
use App\Livewire\Catalog\Show;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

/*
| Spec §3 rows "Importar Excel de expedientes y calendario" (admin only) and
| "Importar/editar catálogo de IE" (admin all cycles, tutor only their cycles, student never).
| Dataset: role × ability × own cycle? → allowed. "own" = the tutor has the cycle in tutor_cycles.
*/

function catalogActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };
}

function cycleFor(User $user, bool $own): Cycle
{
    $cycle = Cycle::factory()->create();
    if ($own && $user->isTutor()) {
        $user->cycles()->attach($cycle->id, ['origin' => TutorCycleOrigin::Manual]);
    }

    return $cycle;
}

it('applies the §3 matrix to the catalogue', function (string $role, string $ability, bool $own, bool $allowed) {
    $user = catalogActor($role);
    $cycle = cycleFor($user, $own);
    $module = Module::factory()->create(['cycle_id' => $cycle->id]);
    $outcome = LearningOutcome::factory()->create(['module_id' => $module->id]);

    $result = match ($ability) {
        'cycle.view' => $user->can('view', $cycle),
        'cycle.create' => $user->can('create', Cycle::class),
        'cycle.update' => $user->can('update', $cycle),
        'cycle.aliases' => $user->can('manageAliases', $cycle),
        'cycle.delete' => $user->can('delete', $cycle),
        'module.view' => $user->can('view', $module),
        'module.create' => $user->can('create', [Module::class, $cycle]),
        'module.update' => $user->can('update', $module),
        'module.import' => $user->can('import', [Module::class, $cycle]),
        'module.delete' => $user->can('delete', $module),
        'outcome.view' => $user->can('view', $outcome),
        'outcome.update' => $user->can('update', $outcome),
        'outcome.delete' => $user->can('delete', $outcome),
    };

    expect($result)->toBe($allowed);
})->with([
    ['admin', 'cycle.view', false, true],
    ['tutor', 'cycle.view', true, true],
    ['tutor', 'cycle.view', false, false],
    ['student', 'cycle.view', false, false],
    ['admin', 'cycle.create', false, true],
    ['tutor', 'cycle.create', true, false],
    ['admin', 'cycle.update', false, true],
    ['tutor', 'cycle.update', true, false],
    ['admin', 'cycle.aliases', false, true],
    ['tutor', 'cycle.aliases', true, false],
    ['admin', 'cycle.delete', false, false],
    ['admin', 'module.view', false, true],
    ['tutor', 'module.view', true, true],
    ['tutor', 'module.view', false, false],
    ['student', 'module.view', false, false],
    ['admin', 'module.create', false, true],
    ['tutor', 'module.create', true, true],
    ['tutor', 'module.create', false, false],
    ['admin', 'module.update', false, true],
    ['tutor', 'module.update', true, true],
    ['tutor', 'module.update', false, false],
    ['student', 'module.update', false, false],
    ['admin', 'module.import', false, true],
    ['tutor', 'module.import', true, true],
    ['tutor', 'module.import', false, false],
    ['student', 'module.import', false, false],
    ['admin', 'module.delete', false, false],
    ['tutor', 'outcome.view', true, true],
    ['tutor', 'outcome.view', false, false],
    ['admin', 'outcome.update', false, true],
    ['tutor', 'outcome.update', true, true],
    ['tutor', 'outcome.update', false, false],
    ['student', 'outcome.update', false, false],
    ['tutor', 'outcome.delete', true, false],
]);

it('applies the §3 matrix to imports', function (string $role, ImportKind $kind, bool $create, bool $viewOwnRun) {
    $user = catalogActor($role);
    $cycle = cycleFor($user, true);
    $run = ImportRun::factory()->create(['kind' => $kind, 'user_id' => $user->id, 'cycle_id' => $kind === ImportKind::Outcomes ? $cycle->id : null]);

    expect($user->can('create', [ImportRun::class, $kind]))->toBe($create)
        ->and($user->can('view', $run))->toBe($viewOwnRun)
        ->and($user->can('apply', $run))->toBe($viewOwnRun)
        ->and($user->can('viewAny', ImportRun::class))->toBe($role === 'admin');
})->with([
    ['admin', ImportKind::Placements, true, true],
    ['admin', ImportKind::Calendar, true, true],
    ['admin', ImportKind::Outcomes, true, true],
    ['tutor', ImportKind::Placements, false, false],
    ['tutor', ImportKind::Calendar, false, false],
    ['tutor', ImportKind::Outcomes, true, true],
    ['student', ImportKind::Placements, false, false],
    ['student', ImportKind::Outcomes, false, false],
]);

it('forbids a tutor the IE import of another tutor or of a cycle they lost', function () {
    $tutor = catalogActor('tutor');
    $cycle = cycleFor($tutor, true);
    $othersRun = ImportRun::factory()->create(['kind' => ImportKind::Outcomes, 'cycle_id' => $cycle->id]);
    $ownRun = ImportRun::factory()->create(['kind' => ImportKind::Outcomes, 'cycle_id' => $cycle->id, 'user_id' => $tutor->id]);

    expect($tutor->can('view', $othersRun))->toBeFalse()->and($tutor->can('view', $ownRun))->toBeTrue();

    $tutor->cycles()->detach($cycle->id);
    expect($tutor->can('view', $ownRun))->toBeFalse();
});

it('protects the import routes: admin 200, others 403', function (string $role, int $status) {
    $user = catalogActor($role);
    $run = ImportRun::factory()->create();

    $this->actingAs($user)->get(route('admin.imports.index'))->assertStatus($status);
    $this->actingAs($user)->get(route('admin.imports.create', ['kind' => 'placements']))->assertStatus($status);
    $this->actingAs($user)->get(route('admin.imports.show', ['run' => $run]))->assertStatus($status);
})->with([
    ['admin', 200],
    ['tutor', 403],
    ['student', 403],
]);

it('protects the import components even without the route middleware (RF-ROL-02)', function (string $role) {
    $user = catalogActor($role);
    $run = ImportRun::factory()->create();

    Livewire::actingAs($user)->test(Upload::class, ['kind' => 'placements'])->assertForbidden();
    Livewire::actingAs($user)->test(Upload::class, ['kind' => 'calendar'])->assertForbidden();
    Livewire::actingAs($user)->test(Preview::class, ['run' => $run])->assertForbidden();
})->with(['tutor', 'student']);

it('protects the catalogue routes', function (string $role, string $route, bool $own, int $status) {
    $user = catalogActor($role);
    $cycle = cycleFor($user, $own);

    $url = str_ends_with($route, '.show') ? route($route, ['cycle' => $cycle]) : route($route);
    $this->actingAs($user)->get($url)->assertStatus($status);
})->with([
    ['admin', 'admin.catalog.index', false, 200],
    ['admin', 'admin.catalog.show', false, 200],
    ['admin', 'admin.catalog.import', false, 200],
    ['tutor', 'admin.catalog.index', true, 403],
    ['tutor', 'tutor.catalog.index', true, 200],
    ['tutor', 'tutor.catalog.show', true, 200],
    ['tutor', 'tutor.catalog.show', false, 403],
    ['tutor', 'tutor.catalog.import', true, 200],
    ['student', 'tutor.catalog.index', false, 403],
    ['student', 'admin.catalog.index', false, 403],
]);

it('protects the catalogue components for students', function () {
    $student = catalogActor('student');
    $cycle = Cycle::factory()->create();

    Livewire::actingAs($student)->test(CatalogIndex::class)->assertForbidden();
    Livewire::actingAs($student)->test(Show::class, ['cycle' => $cycle])->assertForbidden();
    Livewire::actingAs($student)->test(ImportOutcomes::class)->assertForbidden();
});

it('forbids a tutor editing modules of a cycle they do not have (Livewire)', function () {
    $tutor = catalogActor('tutor');
    $own = cycleFor($tutor, true);
    $foreignModule = Module::factory()->create(['cycle_id' => Cycle::factory()->create()->id]);

    // A module of another cycle cannot be reached from the own cycle screen (scoped look-up → 404)
    expect(fn () => Livewire::actingAs($tutor)->test(Show::class, ['cycle' => $own])->call('editModule', $foreignModule->id))
        ->toThrow(ModelNotFoundException::class);
});
