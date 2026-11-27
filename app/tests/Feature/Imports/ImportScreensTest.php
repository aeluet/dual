<?php

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Livewire\Admin\Imports\Index;
use App\Livewire\Admin\Imports\Preview;
use App\Livewire\Admin\Imports\RunsTable;
use App\Livewire\Admin\Imports\Upload;
use App\Models\User;
use Database\Seeders\AcademicYearSeeder;
use Database\Seeders\CycleSeeder;
use Database\Seeders\FixtureCyclesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Imports;
use Tests\Support\SpreadsheetFactory;

beforeEach(function () {
    Storage::fake('imports');
    $this->seed([AcademicYearSeeder::class, CycleSeeder::class, FixtureCyclesSeeder::class]);
    $this->admin = User::factory()->admin()->create();
});

function excel(string $path, string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
}

it('imports both sample Excel files end to end through the screens (spec §12.3, criterion 1)', function () {
    config(['dual.imports.strict_dni' => false]); // anonymised DNIs (tests/Fixtures/README.md)

    // 1. Placements
    Livewire::actingAs($this->admin)->test(Upload::class, ['kind' => 'placements'])
        ->set('file', excel(Imports::fixture('datosAlumnos-motza.xlsm'), 'datosAlumnos-motza.xlsm'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $run = ImportRun::query()->latest('id')->firstOrFail();
    expect($run->status)->toBe(ImportRunStatus::Parsed)
        ->and(Storage::disk('imports')->exists((string) $run->stored_path))->toBeTrue()
        ->and($run->stored_path)->not->toContain('datosAlumnos');

    Livewire::actingAs($this->admin)->test(Preview::class, ['run' => $run])
        ->assertSee('Sara sua, Asier')->assertSee('Du Ma, Air')->assertSee('Zi, Moh')
        ->assertDontSee('11111111Y')
        ->call('confirmApply')
        ->assertDispatched('dialog-open', id: 'confirm-apply')
        ->call('apply')
        ->assertDispatched('announce');

    expect(Placement::query()->count())->toBe(5);

    // 2. Calendar
    Livewire::actingAs($this->admin)->test(Upload::class, ['kind' => 'calendar'])
        ->set('file', excel(Imports::fixture('listado_informePracticasEspecSinObs-Motza.xls'), 'listado.xls'))
        ->call('save')
        ->assertHasNoErrors();

    $calendar = ImportRun::query()->latest('id')->firstOrFail();
    Livewire::actingAs($this->admin)->test(Preview::class, ['run' => $calendar])
        ->assertSee('Cas Mo, Ju')
        ->assertSee(__('import_calendar.preview.c17'))
        ->call('apply');

    expect(PlacementPeriod::query()->count())->toBe(14);

    // 3. History
    Livewire::actingAs($this->admin)->test(RunsTable::class)->assertSee('datosAlumnos-motza.xlsm')->assertSee('listado.xls');
});

it('validates type, content and size of the upload (SEC-17, SEC-19)', function () {
    $renamed = excel(Imports::fixture('listado_informePracticasEspecSinObs-Motza.xls'), 'datosAlumnos.xlsm');
    Livewire::actingAs($this->admin)->test(Upload::class, ['kind' => 'placements'])
        ->set('file', $renamed)->call('save')->assertHasErrors('file');

    Livewire::actingAs($this->admin)->test(Upload::class, ['kind' => 'placements'])
        ->set('file', UploadedFile::fake()->create('big.xlsm', 6000))->call('save')->assertHasErrors('file');

    Livewire::actingAs($this->admin)->test(Upload::class, ['kind' => 'calendar'])
        ->set('file', excel(Imports::fixture('IE_Ziklo_WAG.xlsx'), 'a.pdf'))->call('save')->assertHasErrors('file');

    expect(ImportRun::query()->count())->toBe(0);
});

it('shows the summary, filters rows and the diff (UX-05)', function () {
    Imports::apply(Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements, $this->admin));
    $run = Imports::upload(SpreadsheetFactory::placementsFixture([2 => ['FECHA_FIN' => '2027-06-11 00:00:00.0']]), ImportKind::Placements, $this->admin);

    Livewire::actingAs($this->admin)->test(Preview::class, ['run' => $run])
        ->assertSee(__('imports.preview.summary'))
        ->call('setFilter', 'update')
        ->assertSee('Sara sua, Asier')
        ->assertDontSee('Arena Iri, Ara')
        ->assertSee('2027-06-11')
        ->call('setFilter', 'nonsense')
        ->assertSet('filter', '');
});

it('creates a cycle alias from the preview (RF-IMP-10)', function () {
    CycleAlias::query()->where('alias', 'mecanizado')->delete();
    $run = Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements, $this->admin);
    $row = $run->rows()->where('action', ImportRowAction::Error)->firstOrFail();
    $mkz = Cycle::query()->where('code', 'MKZ')->firstOrFail();

    Livewire::actingAs($this->admin)->test(Preview::class, ['run' => $run])
        ->call('createAlias', $row->id)
        ->assertHasErrors("aliasCycle.{$row->id}")
        ->set("aliasCycle.{$row->id}", $mkz->id)
        ->call('createAlias', $row->id)
        ->assertHasNoErrors();

    expect(CycleAlias::resolve('Mecanizado')?->id)->toBe($mkz->id)
        ->and($row->refresh()->action)->toBe(ImportRowAction::Create);
});

it('lets the admin resolve rows and match calendar rows by hand (RF-CAL-03)', function () {
    Imports::apply(Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements, $this->admin));
    $target = Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Moh'))->with('company')->firstOrFail();
    $target->company->update(['name' => 'Beste Enpresa Bat']);

    $run = Imports::upload(Imports::fixture('listado_informePracticasEspecSinObs-Motza.xls'), ImportKind::Calendar, $this->admin);
    $row = $run->rows()->where('action', ImportRowAction::PendingMatch)->firstOrFail();
    $create = $run->rows()->where('action', ImportRowAction::Create)->firstOrFail();

    Livewire::actingAs($this->admin)->test(Preview::class, ['run' => $run])
        ->call('match', $row->id)
        ->assertHasErrors("matchChoice.{$row->id}")
        ->set("matchChoice.{$row->id}", $target->id)
        ->call('match', $row->id)
        ->assertHasNoErrors()
        ->call('resolve', $create->id, 'discard')
        ->call('resolve', $create->id, 'link') // not allowed for this row
        ->assertDispatched('announce', level: 'error')
        ->call('apply');

    expect($target->periods()->count())->toBe(3)
        ->and($create->refresh()->status->value)->toBe('discarded');
});

it('downloads the rows with errors as CSV and discards a run', function () {
    $run = Imports::upload(SpreadsheetFactory::placementsFixture([4 => ['COD_CENTRO' => '1']]), ImportKind::Placements, $this->admin);

    Livewire::actingAs($this->admin)->test(Preview::class, ['run' => $run])
        ->call('downloadErrors')
        ->assertFileDownloaded('errors-placements-'.$run->id.'.csv');

    Livewire::actingAs($this->admin)->test(Preview::class, ['run' => $run])
        ->call('discard')
        ->assertRedirect(route('admin.imports.index'));

    expect($run->refresh()->status)->toBe(ImportRunStatus::Discarded)
        ->and($run->rows()->count())->toBe(0)
        ->and(Storage::disk('imports')->allFiles())->toBe([]);
});

it('renders the screens over HTTP', function () {
    $run = Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements, $this->admin);

    $this->actingAs($this->admin)->get(route('admin.imports.index'))->assertOk()->assertSeeLivewire(Index::class);
    $this->actingAs($this->admin)->get(route('admin.imports.create', ['kind' => 'calendar']))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.imports.show', ['run' => $run]))->assertOk()->assertSee('Sara sua, Asier');
    $this->actingAs($this->admin)->get('/admin/imports/new/outcomes')->assertNotFound();
});
