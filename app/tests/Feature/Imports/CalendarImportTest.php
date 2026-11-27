<?php

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Imports\Actions\ResolveImportRow;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRowResolution;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Placements\Models\Student;
use Database\Seeders\AcademicYearSeeder;
use Database\Seeders\CycleSeeder;
use Database\Seeders\FixtureCyclesSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Imports;
use Tests\Support\SpreadsheetFactory;

beforeEach(function () {
    Storage::fake('imports');
    $this->seed([AcademicYearSeeder::class, CycleSeeder::class, FixtureCyclesSeeder::class]);
    Imports::apply(Imports::upload(SpreadsheetFactory::placementsFixture(), ImportKind::Placements));
});

function calendarRun()
{
    return Imports::upload(Imports::fixture('listado_informePracticasEspecSinObs-Motza.xls'), ImportKind::Calendar);
}

it('matches the 5 students of the calendar to their placements (spec §12.3 criterion 1)', function () {
    $run = calendarRun();

    expect($run->rows()->count())->toBe(5)
        ->and($run->rows()->get()->every(fn (ImportRow $r) => $r->action === ImportRowAction::Create))->toBeTrue()
        ->and($run->summary['year'])->toBe(2026)
        ->and($run->summary['periods'])->toBe(14)
        ->and(PlacementPeriod::query()->count())->toBe(0); // preview writes nothing

    $run = Imports::apply($run);

    expect($run->summary['applied'])->toMatchArray(['placements' => 5, 'periods' => 14])
        ->and(PlacementPeriod::query()->count())->toBe(14);

    $juan = Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Ju'))->firstOrFail();
    $periods = $juan->periods()->get();
    expect($periods)->toHaveCount(3)
        ->and($periods->sum('total_hours'))->toBe(128 + 327 + 520)
        ->and($periods->first()->weekdays)->toBe(['L', 'M', 'X', 'J', 'V'])
        ->and($periods->first()->slot2_start)->toStartWith('14:00');

    $asier = Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Asier'))->firstOrFail();
    expect($asier->periods()->first()->rotating_shifts)->toBeTrue();
});

it('re-importing replaces the periods and never duplicates them (RF-CAL-04)', function () {
    Imports::apply(calendarRun());
    $again = calendarRun();

    expect($again->rows()->get()->every(fn (ImportRow $r) => $r->action === ImportRowAction::Unchanged))->toBeTrue();

    Imports::apply($again);
    expect(PlacementPeriod::query()->count())->toBe(14);
});

it('leaves a namesake pending and never assigns it on its own (RF-CAL-03)', function () {
    // Second "Du Ma, Air" in the same cycle and company → ambiguous
    $other = Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Air'))->firstOrFail();
    Placement::factory()->create([
        'student_id' => Student::factory()->create(['first_name' => 'Air', 'last_name_1' => 'Du', 'last_name_2' => 'Ma'])->id,
        'cycle_id' => $other->cycle_id,
        'company_id' => $other->company_id,
        'academic_year_id' => $other->academic_year_id,
    ]);

    $run = calendarRun();
    $row = $run->rows()->where('action', ImportRowAction::PendingMatch)->firstOrFail();

    expect($run->rows()->where('action', ImportRowAction::PendingMatch)->count())->toBe(1)
        ->and(collect($row->errors)->pluck('key'))->toContain('import_calendar.warnings.ambiguous')
        ->and($row->payload['candidates'])->toHaveCount(2);

    Imports::apply($run);
    expect($other->periods()->count())->toBe(0);

    // The admin picks it by hand
    $run2 = calendarRun();
    $row2 = $run2->rows()->where('action', ImportRowAction::PendingMatch)->firstOrFail();
    expect(app(ResolveImportRow::class)($row2, ImportRowResolution::Match, 999999))->toBeFalse()
        ->and(app(ResolveImportRow::class)($row2, ImportRowResolution::Match, $other->id))->toBeTrue();
    Imports::apply($run2);

    expect($other->periods()->count())->toBe(2);
});

it('matches companies without their legal form, and leaves a different company pending (A-9)', function () {
    $placement = Placement::query()->whereHas('student', fn ($q) => $q->where('first_name', 'Moh'))->with('company')->firstOrFail();
    $placement->company->update(['name' => 'Elay Lan SLU']);

    expect(calendarRun()->rows()->get()->every(fn (ImportRow $r) => $r->action === ImportRowAction::Create))->toBeTrue();

    $placement->company_id = Company::factory()->create(['name' => 'Beste Bat, S.A.'])->id;
    $placement->save();

    $row = calendarRun()->rows()->where('action', ImportRowAction::PendingMatch)->firstOrFail();
    expect(collect($row->errors)->pluck('key'))->toContain('import_calendar.warnings.company_mismatch')
        ->and($row->payload['candidates'])->toBe([$placement->id]);
});

it('flags unknown cycles with the option to create the alias', function () {
    Cycle::query()->where('code', 'MEK')->firstOrFail()->aliases()->where('source', 'xls_eu')->delete();

    $row = calendarRun()->rows()->where('action', ImportRowAction::Error)->firstOrFail();

    expect($row->payload['flags']['needs_alias'])->toBe('Mekatronika Industriala');
});
