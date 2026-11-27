<?php

use App\Domain\Catalog\Actions\AddCycleAlias;
use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Imports\Actions\ExportImportErrors;
use App\Domain\Imports\Actions\ResolveImportRow;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRowResolution;
use App\Domain\Imports\Enums\ImportRowStatus;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Support\ImportPipeline;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Shared\Normalizers\Dni;
use App\Models\User;
use Database\Seeders\AcademicYearSeeder;
use Database\Seeders\CycleSeeder;
use Database\Seeders\FixtureCyclesSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Imports;
use Tests\Support\SpreadsheetFactory;

beforeEach(function () {
    Storage::fake('imports');
    $this->seed([AcademicYearSeeder::class, CycleSeeder::class, FixtureCyclesSeeder::class]);
});

function actionsOf($run): array
{
    return $run->rows()->get()->mapWithKeys(fn (ImportRow $r) => [$r->row_no => $r->action->value])->all();
}

it('previews the 5 students of the fixture without writing anything (RF-IMP-02)', function () {
    $run = Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements);

    expect($run->status)->toBe(ImportRunStatus::Parsed)
        ->and(actionsOf($run))->toBe([2 => 'create', 3 => 'create', 4 => 'create', 5 => 'create', 6 => 'create'])
        ->and($run->summary['actions']['create'])->toBe(5)
        ->and($run->summary['end'])->toBe('fin_marker')
        ->and(Student::query()->count())->toBe(0)
        ->and(Placement::query()->count())->toBe(0)
        ->and(Company::query()->count())->toBe(0);
});

it('creates the placements as Intentsiboa from import, and a re-import is all "unchanged"', function () {
    $path = SpreadsheetFactory::placementsFixture();
    $run = Imports::apply(Imports::upload($path, ImportKind::Placements));

    expect($run->status)->toBe(ImportRunStatus::Applied)
        ->and($run->summary['applied'])->toMatchArray(['created' => 5, 'failed' => 0])
        ->and($run->stored_path)->toBeNull()
        ->and(Placement::query()->count())->toBe(5)
        ->and(Company::query()->count())->toBe(4);

    $placement = Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Asier'))->with(['student', 'company', 'cycle'])->firstOrFail();
    expect($placement->modality)->toBe(Modality::Intentsiboa)
        ->and($placement->source)->toBe(PlacementSource::Import)
        ->and($placement->cycle->code)->toBe('PPFM')
        ->and($placement->company->cif)->toBe('F75058347')
        ->and($placement->starts_on->format('Y-m-d'))->toBe('2026-06-17')
        ->and($placement->prior_hours)->toBe(128)
        ->and($placement->raw_import)->toMatchArray(['LANEKI_BAINO_LEHEN' => '4'])
        ->and($placement->imported_fields)->toContain('starts_on', 'company_id', 'first_name')
        ->and($placement->isFieldImported('tutor_id'))->toBeFalse()
        ->and($placement->purge_after?->format('Y-m-d'))->toBe('2029-06-30')
        ->and($placement->student->dni)->toBe('11111111H')
        ->and(Student::findByDni('11111111H')?->id)->toBe($placement->student_id);

    $again = Imports::upload($path, ImportKind::Placements);
    expect(array_unique(actionsOf($again)))->toBe([2 => 'unchanged']);
});

it('never overwrites the tutor, the email or the modality on re-import (RF-IMP-06)', function () {
    $path = SpreadsheetFactory::placementsFixture();
    Imports::apply(Imports::upload($path, ImportKind::Placements));

    $tutor = User::factory()->tutor()->create();
    $placement = Placement::query()->with('student')->firstOrFail();
    $placement->tutor_id = $tutor->id;
    $placement->modality = Modality::Orokorra;
    $placement->save();
    $placement->student->update(['email' => 'ikaslea@example.com']);

    $changed = SpreadsheetFactory::placementsFixture([2 => ['FECHA_FIN' => '2027-06-11 00:00:00.0', 'NOMBRE' => 'Asier Jon']]);
    $run = Imports::upload($changed, ImportKind::Placements);
    $row = $run->rows()->where('row_no', 2)->firstOrFail();

    expect($row->action)->toBe(ImportRowAction::Update)
        ->and($row->payload['diff'])->toMatchArray([
            'first_name' => ['old' => 'Asier', 'new' => 'Asier Jon'],
            'ends_on' => ['old' => '2027-06-04', 'new' => '2027-06-11'],
        ]);

    Imports::apply($run);
    $placement->refresh()->load('student');

    expect($placement->tutor_id)->toBe($tutor->id)
        ->and($placement->modality)->toBe(Modality::Orokorra)
        ->and($placement->student->email)->toBe('ikaslea@example.com')
        ->and($placement->student->first_name)->toBe('Asier Jon')
        ->and($placement->ends_on->format('Y-m-d'))->toBe('2027-06-11');
});

it('marks another company in the same year as a conflict that the admin resolves (RF-IMP-05)', function () {
    Imports::apply(Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements));

    $path = SpreadsheetFactory::placementsFixture([2 => ['CIF' => 'B20541728', 'EMPRESA' => 'MAYLOR ESTUDIOS Y PROGRAMACION, S.L.']]);
    $run = Imports::upload($path, ImportKind::Placements);
    $row = $run->rows()->where('row_no', 2)->firstOrFail();

    expect($row->action)->toBe(ImportRowAction::Conflict)
        ->and(collect($row->errors)->pluck('key'))->toContain('import_placements.warnings.other_company')
        ->and($run->summary['unresolved'])->toBe(1)
        ->and(ResolveImportRow::allowed($row))->toContain(ImportRowResolution::Update)
        ->and(app(ResolveImportRow::class)($row, ImportRowResolution::Link))->toBeFalse();

    // Unresolved conflicts are left out
    $copy = Imports::upload($path, ImportKind::Placements);
    Imports::apply($copy);
    expect(Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Asier'))->with('company')->first()->company->cif)->toBe('F75058347');

    // Resolved with "update": the company changes
    $run2 = Imports::upload($path, ImportKind::Placements);
    expect(app(ResolveImportRow::class)($run2->rows()->where('row_no', 2)->firstOrFail(), ImportRowResolution::Update))->toBeTrue();
    Imports::apply($run2);

    expect(Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Asier'))->with('company')->first()->company->cif)->toBe('B20541728')
        ->and($run2->refresh()->summary['applied']['updated'])->toBe(1);
});

it('proposes linking a student created by hand, never a duplicate (RF-IMP-07)', function () {
    $manual = Placement::factory()->manual()->create([
        'student_id' => Student::factory()->create(['dni' => '11111111H', 'first_name' => 'Asier', 'last_name_1' => 'Sara', 'email' => 'asier@example.com'])->id,
        'cycle_id' => Cycle::query()->where('code', 'PPFM')->value('id'),
    ]);

    $run = Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements);
    $row = $run->rows()->where('row_no', 2)->firstOrFail();

    expect($row->action)->toBe(ImportRowAction::Conflict)
        ->and($row->payload['flags'])->toHaveKey('manual_student')
        ->and(ResolveImportRow::allowed($row))->toContain(ImportRowResolution::Link);

    app(ResolveImportRow::class)($row, ImportRowResolution::Link);
    $run = Imports::apply($run);

    expect(Student::query()->count())->toBe(5)
        ->and($run->summary['applied']['linked'])->toBe(1)
        ->and($manual->refresh()->modality)->toBe(Modality::Orokorra)
        ->and($manual->starts_on->format('Y-m-d'))->toBe('2026-06-17')
        ->and(Student::findByDni('11111111H')->email)->toBe('asier@example.com');
});

it('creates the missing alias from the preview and re-evaluates the rows (RF-IMP-10)', function () {
    CycleAlias::query()->where('alias', 'mecanizado')->delete();
    $run = Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements);
    $row = $run->rows()->where('row_no', 5)->firstOrFail();

    expect($row->action)->toBe(ImportRowAction::Error)
        ->and($row->payload['flags']['needs_alias'])->toBe('Mecanizado')
        ->and($run->summary['actions']['error'])->toBe(1);

    app(AddCycleAlias::class)(Cycle::query()->where('code', 'MKZ')->firstOrFail(), 'Mecanizado', AliasSource::XlsmEs);
    app(ImportPipeline::class)->refresh($run);

    expect($run->rows()->where('row_no', 5)->first()->action)->toBe(ImportRowAction::Create)
        ->and($run->refresh()->summary['actions']['error'])->toBe(0);
});

it('puts withdrawals in "baja" (RF-IMP-09)', function () {
    $path = SpreadsheetFactory::placementsFixture([3 => ['BAJA' => 'Sí', 'F_BAJA' => '2026-11-02 00:00:00.0', 'RAZON_BAJA' => 'Lana']]);
    Imports::apply(Imports::upload($path, ImportKind::Placements));

    $placement = Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Ara'))->firstOrFail();
    expect($placement->status)->toBe(PlacementStatus::Withdrawn)
        ->and($placement->withdrawn_on->format('Y-m-d'))->toBe('2026-11-02')
        ->and($placement->withdrawal_reason)->toBe('Lana');
});

it('keeps invalid rows out and exports them as CSV without DNI (RF-IMP-08)', function () {
    $path = SpreadsheetFactory::placementsFixture([4 => ['COD_CENTRO' => '099999'], 6 => ['DNI' => '1234']]);
    $run = Imports::apply(Imports::upload($path, ImportKind::Placements));

    expect($run->summary['applied'])->toMatchArray(['created' => 3, 'failed' => 2])
        ->and($run->rows()->where('status', ImportRowStatus::Failed)->count())->toBe(2);

    $csv = app(ExportImportErrors::class)($run);
    expect($csv)->toContain('Cas Mo, Ju')->toContain('Du Ma, Air')
        ->not->toContain('33333333P')->not->toContain('1234;');
});

it('rejects the anonymised fixture DNIs when strict, imports them with a warning when relaxed', function () {
    config(['dual.imports.strict_dni' => true]);
    $strict = Imports::upload(Imports::fixture('datosAlumnos-motza.xlsm'), ImportKind::Placements);
    expect($strict->summary['actions']['error'])->toBe(5);

    config(['dual.imports.strict_dni' => false]);
    $relaxed = Imports::apply(Imports::upload(Imports::fixture('datosAlumnos-motza.xlsm'), ImportKind::Placements));
    expect($relaxed->summary['applied']['created'])->toBe(5)
        ->and($relaxed->summary['warnings'])->toBe(5);
});

it('fails the run with a readable reason for a wrong file', function () {
    $run = Imports::upload(Imports::fixture('IE_Ziklo_WAG.xlsx'), ImportKind::Placements);

    expect($run->status)->toBe(ImportRunStatus::Failed)
        ->and($run->failure)->toBe('imports.rejected.missing_sheet')
        ->and($run->rows()->count())->toBe(0);
});

it('applies 1 000 rows in less than 60 seconds (RNF-02)', function () {
    $extra = [];
    for ($i = 0; $i < 995; $i++) {
        $number = sprintf('%08d', 60000000 + $i);
        $extra[] = [
            'COD_CENTRO' => '013020', 'MODALIDAD' => 'Beca', 'CURSO_ACADEMICO' => '2026',
            'FECHA_INICIO' => '2026-09-01 00:00:00.0', 'FECHA_FIN' => '2027-06-04 00:00:00.0',
            'DNI' => $number.Dni::controlLetter($number),
            'NOMBRE' => 'Ikasle'.$i, 'APELLIDO_1' => 'Abizen'.$i, 'NIVEL' => 'CFGS', 'ESPECIALIDAD' => 'Mecatrónica Industrial',
            'CIF' => 'B20541728', 'EMPRESA' => 'MAYLOR ESTUDIOS Y PROGRAMACION, S.L.',
        ];
    }
    $path = SpreadsheetFactory::placementsFixture([], $extra);

    $start = microtime(true);
    $run = Imports::apply(Imports::upload($path, ImportKind::Placements));

    expect($run->summary['applied']['created'])->toBe(1000)
        ->and(microtime(true) - $start)->toBeLessThan(60);
})->group('slow');
