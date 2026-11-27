<?php

use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Parsers\CalendarXlsParser;
use App\Domain\Imports\Support\ParseResult;
use Tests\Support\SpreadsheetFactory;

function calendarFixture(): ParseResult
{
    return app(CalendarXlsParser::class)->parse(base_path('tests/Fixtures/listado_informePracticasEspecSinObs-Motza.xls'));
}

it('reads the blocks, students and periods of the fixture', function () {
    $result = calendarFixture();
    $rows = collect($result->rows);

    expect($result->meta['year'])->toBe(2026)
        ->and($result->meta['blocks'])->toHaveCount(8)
        ->and(collect($result->meta['blocks'])->where('periods', 0))->toHaveCount(3)
        ->and($rows)->toHaveCount(14)
        ->and($rows->pluck('data.student_name')->unique()->count())->toBe(5)
        ->and($rows->every(fn ($r) => $r->issues === []))->toBeTrue();
});

it('inherits the student from the previous row of the same block', function () {
    $rows = collect(calendarFixture()->rows);

    expect($rows->where('data.student_name', 'Cas Mo, Ju')->pluck('rowNo')->all())->toBe([18, 19, 20])
        ->and($rows->where('data.student_name', 'Du Ma, Air')->pluck('rowNo')->all())->toBe([11, 12]);
});

it('maps the period columns by their text', function () {
    $rows = collect(calendarFixture()->rows);

    expect($rows->firstWhere('rowNo', 12)->data)->toMatchArray([
        'cycle_name' => 'Administrazioa Eta Finantzak',
        'course' => '2.GLH',
        'student_name' => 'Du Ma, Air',
        'company_name' => 'SARETEKNIKA SERVICIOS GLOBALES DE POSVENTA, S.COOP',
        'call_no' => 1,
        'starts_on' => '2027-02-25',
        'ends_on' => '2027-06-04',
        'days' => 62,
        'weekdays' => ['L', 'M', 'X', 'J', 'V'],
        'slot1_start' => '08:00',
        'slot1_end' => '13:00',
        'slot2_start' => '14:00',
        'slot2_end' => '17:00',
        'rotating_shifts' => false,
        'hours_per_day' => '8.00',
        'total_hours' => 496,
    ])->and($rows->firstWhere('rowNo', 11)->data['slot2_start'])->toBeNull()
        ->and($rows->firstWhere('rowNo', 31)->data['rotating_shifts'])->toBeTrue()   // Txan. = X
        ->and($rows->firstWhere('rowNo', 44)->data['student_name'])->toBe('Zi, Moh');
});

it('flags rows without student, bad dates and missing headers', function () {
    $header = ['Ikaslea', 'Dei.', 'Hasiera', 'Amaiera', 'Egunen kop.', 'Al', 'Ar', 'Az', 'Og', 'Or', 'La', 'Ig', 'Hasi. ordua', 'Buk. ordua', 'Txan.', 'Hasi. ordua', 'Buk. ordua', 'OE', 'GO', 'Enpresa'];
    $path = SpreadsheetFactory::xls([
        ['Espezialitatea: Web Aplikazioen Garapena - Loe  (Epealdi arrunta )'],
        ['Ikasturtea: 2.GLH', null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, 'Ordu kop.: 0'],
        $header,
        ['', '1', '2026/09/01', '2026/09/30', '20', 'X', null, null, null, null, null, null, '08:00', '13:00', null, null, null, '5', '100', 'ACME'],
        ['Agirre Bilbao, Ane', '1', '2026/09/31', '2026/10/30', '20', 'X', 'X', null, null, null, null, null, '08:00', '13:00', null, null, null, '5', '100', 'ACME, S.L.'],
        ['Espezialitatea: Mekatronika Industriala - Loe'],
        ['', '1', '2026/09/01', '2026/09/30', '20', 'X'], // new block: nothing to inherit
    ]);

    $result = app(CalendarXlsParser::class)->parse($path);
    $rows = collect($result->rows);

    expect($rows)->toHaveCount(3)
        ->and($rows[0]->issues[0]['key'])->toBe('import_calendar.errors.no_student')
        ->and(collect($rows[1]->issues)->pluck('key'))->toContain('import_calendar.errors.invalid_date')
        ->and($rows[1]->data['weekdays'])->toBe(['L', 'M'])
        ->and($rows[2]->issues[0]['key'])->toBe('import_calendar.errors.no_header')
        ->and($result->meta['year'])->toBeNull();
});

it('rejects files that are not the calendar report', function () {
    expect(fn () => app(CalendarXlsParser::class)->parse(base_path('tests/Fixtures/IE_Ziklo_WAG.xlsx')))->toThrow(ImportFileRejected::class);

    $notReport = SpreadsheetFactory::xls([['Hello'], ['World']]);
    expect(fn () => app(CalendarXlsParser::class)->parse($notReport))->toThrow(ImportFileRejected::class);
});
