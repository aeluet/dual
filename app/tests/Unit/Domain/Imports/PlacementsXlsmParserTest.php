<?php

use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Parsers\PlacementsXlsmParser;
use Tests\Support\SpreadsheetFactory;

function placementsParser(bool $strictDni = true): PlacementsXlsmParser
{
    config(['dual.imports.strict_dni' => $strictDni]);

    return app(PlacementsXlsmParser::class);
}

const XLSM_HEADERS = ['COD_CENTRO', 'MODALIDAD', 'CURSO_ACADEMICO', 'FECHA_INICIO', 'FECHA_FIN', 'DNI', 'NOMBRE', 'APELLIDO_1', 'APELLIDO_2', 'SEXO', 'NIVEL', 'ESPECIALIDAD', 'CIF', 'EMPRESA', 'TERRITORIO2', 'ANULADA', 'RENUNCIA', 'BAJA', 'F_BAJA', 'RAZON_BAJA', 'F_INI_PRAC_FORMEMPRESA', 'F_FIN_PRAC_FORMEMPRESA', 'CIF_FORMEMPRESA', 'DENOMINACION_FORMEMPRESA', 'HORASTOTALES_FORMEMPRESA', 'LANEKI_BAINO_LEHEN'];

/** @param array<string, string> $values */
function xlsmRow(array $values): array
{
    $base = [
        'COD_CENTRO' => '013020', 'MODALIDAD' => 'Beca', 'CURSO_ACADEMICO' => '2026',
        'FECHA_INICIO' => '2026-09-01 00:00:00.0', 'FECHA_FIN' => '2027-06-04 00:00:00.0',
        'DNI' => '12345678Z', 'NOMBRE' => 'Ane', 'APELLIDO_1' => 'Agirre', 'APELLIDO_2' => 'Bilbao', 'SEXO' => 'M',
        'NIVEL' => 'CFGS', 'ESPECIALIDAD' => 'Desarrollo De Aplicaciones Web', 'CIF' => 'B20541728', 'EMPRESA' => 'MAYLOR, S.L.',
        'TERRITORIO2' => 'Gipuzkoa', 'ANULADA' => '', 'RENUNCIA' => '', 'BAJA' => '', 'F_BAJA' => '0', 'RAZON_BAJA' => '',
        'F_INI_PRAC_FORMEMPRESA' => '0', 'F_FIN_PRAC_FORMEMPRESA' => '0', 'CIF_FORMEMPRESA' => '', 'DENOMINACION_FORMEMPRESA' => '',
        'HORASTOTALES_FORMEMPRESA' => '0', 'LANEKI_BAINO_LEHEN' => '4',
    ];

    return array_map(fn (string $h) => ($values + $base)[$h], XLSM_HEADERS);
}

it('reads the 5 students of the fixture and stops at </Fin>', function () {
    $result = placementsParser(false)->parse(base_path('tests/Fixtures/datosAlumnos-motza.xlsm'));

    expect($result->rows)->toHaveCount(5)
        ->and(collect($result->rows)->pluck('rowNo')->all())->toBe([2, 3, 4, 5, 6])
        ->and($result->meta['end'])->toBe('fin_marker');

    $first = $result->rows[0]->data;
    expect($first)->toMatchArray([
        'centre_code' => '013020',
        'contract_type' => 'beka',
        'start_year' => 2026,
        'starts_on' => '2026-06-17',
        'ends_on' => '2027-06-04',
        'dni' => '11111111Y',
        'first_name' => 'Asier',
        'last_name_1' => 'Sara',
        'last_name_2' => 'sua',
        'sex' => 'V',
        'level' => 'CFGS',
        'cycle_name' => 'Programación De La Producción En Fabricac. Mecánic',
        'cif' => 'F75058347',
        'company_name' => 'ULMA PACKAGING, S.COOP.',
        'territory' => 'Gipuzkoa',
        'withdrawn' => false,
        'withdrawn_on' => null,
        'prior_company_cif' => 'F20023065',
        'prior_company_name' => 'ULMA PACKAGING, S.COOP.',
        'prior_starts_on' => '2026-05-12',
        'prior_ends_on' => '2026-06-04',
        'prior_hours' => 128,
    ])->and($first['raw_import'])->toMatchArray(['LANEKI_BAINO_LEHEN' => '4', 'LANEKI_ONDOREN' => '4', 'TRABAJADOR_EMPRESA' => 'N'])
        ->and($first['raw_import'])->not->toHaveKeys(['DNI', 'NOMBRE', 'COD_CENTRO', 'CENTRO']);

    // Row 3: no previous placement ("0" = empty); row 5: no second surname; row 4: Contrato
    expect($result->rows[1]->data['prior_company_cif'])->toBeNull()
        ->and($result->rows[1]->data['prior_hours'])->toBeNull()
        ->and($result->rows[3]->data['last_name_2'])->toBeNull()
        ->and($result->rows[2]->data['contract_type'])->toBe('kontratua');
});

it('rejects the anonymised DNIs of the fixture when the control letter is checked', function () {
    $result = placementsParser(true)->parse(base_path('tests/Fixtures/datosAlumnos-motza.xlsm'));

    expect(collect($result->rows)->every(fn ($row) => $row->hasErrors()))->toBeTrue()
        ->and($result->rows[0]->issues[0]['key'])->toBe('import_placements.errors.invalid_dni');
});

it('only warns about the control letter when the strict check is off (non-production)', function () {
    $result = placementsParser(false)->parse(base_path('tests/Fixtures/datosAlumnos-motza.xlsm'));

    expect($result->rows[0]->hasErrors())->toBeFalse()
        ->and($result->rows[0]->issues[0])->toMatchArray(['level' => 'warning', 'key' => 'import_placements.warnings.dni_control_letter']);
});

it('maps columns by header name, not by position', function () {
    $headers = array_reverse(XLSM_HEADERS);
    $row = array_reverse(xlsmRow([]));
    $path = SpreadsheetFactory::xlsx([$headers, $row, ['</Fin>']], 'ALUMNOS', 'xlsm');

    $result = placementsParser()->parse($path);

    expect($result->rows)->toHaveCount(1)
        ->and($result->rows[0]->data)->toMatchArray(['dni' => '12345678Z', 'first_name' => 'Ane', 'cif' => 'B20541728']);
});

it('stops after two empty rows when </Fin> is missing', function () {
    $path = SpreadsheetFactory::xlsx([
        1 => XLSM_HEADERS,
        2 => xlsmRow([]),
        3 => xlsmRow(['DNI' => '00000000T']),
        6 => xlsmRow(['DNI' => 'X1234567L']), // after 2 empty rows: ignored
    ], 'ALUMNOS');

    $result = placementsParser()->parse($path);

    expect($result->rows)->toHaveCount(2)->and($result->meta['end'])->toBe('empty_rows');
});

it('validates each row (centre, DNI, names, dates, CIF, cycle, modality)', function (array $values, string $key) {
    $path = SpreadsheetFactory::xlsx([XLSM_HEADERS, xlsmRow($values), ['</Fin>']], 'ALUMNOS');

    $issues = collect(placementsParser()->parse($path)->rows[0]->issues)->pluck('key');

    expect($issues)->toContain($key);
})->with([
    'other centre' => [['COD_CENTRO' => '012345'], 'import_placements.errors.wrong_centre'],
    'DNI format' => [['DNI' => '1234'], 'import_placements.errors.invalid_dni'],
    'DNI letter' => [['DNI' => '12345678A'], 'import_placements.errors.invalid_dni'],
    'no name' => [['NOMBRE' => ''], 'import_placements.errors.missing_first_name'],
    'no surname' => [['APELLIDO_1' => ''], 'import_placements.errors.missing_last_name'],
    'bad date' => [['FECHA_INICIO' => '2026-13-01'], 'import_placements.errors.invalid_date'],
    'end before start' => [['FECHA_INICIO' => '2027-07-01', 'FECHA_FIN' => '2027-06-01'], 'import_placements.errors.dates_inverted'],
    'no company' => [['CIF' => '0'], 'import_placements.errors.missing_company'],
    'invalid CIF' => [['CIF' => 'B20541729'], 'import_placements.errors.invalid_cif'],
    'no cycle' => [['ESPECIALIDAD' => ''], 'import_placements.errors.missing_cycle'],
    'bad year' => [['CURSO_ACADEMICO' => 'dos mil'], 'import_placements.errors.invalid_year'],
    'unknown modality' => [['MODALIDAD' => 'Otra'], 'import_placements.errors.invalid_contract_type'],
]);

it('reads withdrawals (RF-IMP-09)', function () {
    $path = SpreadsheetFactory::xlsx([
        XLSM_HEADERS,
        xlsmRow(['BAJA' => 'Sí', 'F_BAJA' => '2026-11-02 00:00:00.0', 'RAZON_BAJA' => 'Lana utzi du', 'CIF' => '0']),
        xlsmRow(['RENUNCIA' => 'Sí', 'F_BAJA' => '0']),
        ['</Fin>'],
    ], 'ALUMNOS');

    [$baja, $renuncia] = placementsParser()->parse($path)->rows;

    expect($baja->data)->toMatchArray(['withdrawn' => true, 'withdrawn_on' => '2026-11-02', 'withdrawal_reason' => 'Lana utzi du', 'cif' => null])
        ->and($baja->hasErrors())->toBeFalse() // no company is fine for a withdrawal
        ->and($renuncia->data)->toMatchArray(['withdrawn' => true, 'withdrawn_on' => null, 'withdrawal_reason' => 'RENUNCIA'])
        ->and(collect($renuncia->issues)->pluck('key'))->toContain('import_placements.warnings.withdrawal_without_date');
});

it('rejects files without the ALUMNOS sheet, without required headers or with too many rows', function () {
    config(['dual.imports.max_rows' => 3]);

    $noSheet = SpreadsheetFactory::xlsx([XLSM_HEADERS], 'Hoja1');
    $noHeaders = SpreadsheetFactory::xlsx([['COD_CENTRO', 'DNI'], ['013020', '12345678Z']], 'ALUMNOS');
    $tooMany = SpreadsheetFactory::xlsx([XLSM_HEADERS, xlsmRow([]), xlsmRow([]), xlsmRow([]), xlsmRow([])], 'ALUMNOS');

    foreach (['missing_sheet' => $noSheet, 'missing_headers' => $noHeaders, 'too_many_rows' => $tooMany] as $reason => $path) {
        try {
            placementsParser()->parse($path);
            $this->fail('expected rejection: '.$reason);
        } catch (ImportFileRejected $e) {
            expect($e->reason)->toBe($reason);
        }
    }
});

it('keeps the memory low with the 65 000 declared rows (S0-5)', function () {
    $before = memory_get_usage(true);
    placementsParser(false)->parse(base_path('tests/Fixtures/datosAlumnos-motza.xlsm'));

    expect(memory_get_peak_usage(true))->toBeLessThan(128 * 1024 * 1024)
        ->and(memory_get_usage(true) - $before)->toBeLessThan(32 * 1024 * 1024);
});
