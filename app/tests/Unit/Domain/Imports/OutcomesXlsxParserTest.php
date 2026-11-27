<?php

use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Parsers\OutcomesXlsxParser;
use Tests\Support\SpreadsheetFactory;

it('reads the WAG fixture: 9 modules and 63 IE (7,7,9,5,7,7,9,6,6)', function () {
    $result = app(OutcomesXlsxParser::class)->parse(base_path('tests/Fixtures/IE_Ziklo_WAG.xlsx'));

    $modules = collect($result->rows)->where('data.type', 'module');
    $outcomes = collect($result->rows)->where('data.type', 'outcome');

    expect($modules)->toHaveCount(9)
        ->and($outcomes)->toHaveCount(63)
        ->and($modules->pluck('data.number')->all())->toBe([1, 2, 3, 4, 5, 6, 7, 8, 9])
        ->and($outcomes->groupBy('data.module_number')->map->count()->values()->all())->toBe([7, 7, 9, 5, 7, 7, 9, 6, 6])
        ->and($result->meta)->toMatchArray(['modules' => 9, 'outcomes' => 63])
        ->and(collect($result->rows)->every(fn ($row) => $row->issues === []))->toBeTrue();
});

it('normalises names and texts and accepts "MOD5_" and "IE5.XML" without spaces', function () {
    $result = app(OutcomesXlsxParser::class)->parse(base_path('tests/Fixtures/IE_Ziklo_WAG.xlsx'));
    $rows = collect($result->rows);

    expect($rows->firstWhere('data.number', 1)->data)->toBe(['type' => 'module', 'number' => 1, 'name' => 'MARKATZEKO LENGOAIAK ETA INFORMAZIOA KUDEATZEKO SISTEMAK'])
        ->and($rows->first(fn ($r) => $r->data['type'] === 'module' && $r->data['number'] === 5)->data['name'])->toBe('INFORMATIKA SISTEMAK')
        ->and($rows->first(fn ($r) => $r->data['type'] === 'outcome' && $r->data['module_number'] === 1 && $r->data['number'] === 5)->data['text'])
        ->toStartWith('XML dokumentuen gaineko bihurketak')
        // "Web  aplikazioen  exekuzioa" → single spaces
        ->and($rows->first(fn ($r) => $r->data['type'] === 'outcome' && $r->data['module_number'] === 8 && $r->data['number'] === 5)->data['text'])
        ->toStartWith('Web aplikazioen exekuzioa egiaztatzen du, eta,');
});

it('ignores row 1 and columns B-L, flags orphan IE and duplicates', function () {
    $path = SpreadsheetFactory::xlsx([
        ['MOD 1_ESTO NO ES UN MODULO PORQUE ES LA FILA 1'],
        ['IE1. Moduluaren aurretik'],
        ['MOD 1.0 _ LEHENA', '1', '2'],
        ['IE 1 .  Lehen   emaitza', 'X'],
        ['IE1. Bikoiztua'],
        ['Oharra: hau ez da ezer'],
        ['MOD2_BIGARRENA'],
        ['IE2.Bigarren emaitza'],
    ]);

    $result = app(OutcomesXlsxParser::class)->parse($path);
    $rows = collect($result->rows);

    expect($rows->where('data.type', 'module')->pluck('data.name')->all())->toBe(['LEHENA', 'BIGARRENA'])
        ->and($rows->firstWhere('rowNo', 4)->data['text'])->toBe('Lehen emaitza')
        ->and($rows->firstWhere('rowNo', 2)->issues[0]['key'])->toBe('catalog.import.errors.outcome_without_module')
        ->and($rows->firstWhere('rowNo', 5)->issues[0]['key'])->toBe('catalog.import.errors.duplicate_outcome')
        ->and($result->meta['ignored_lines'])->toBe([6]);
});

it('rejects files without modules or of another type', function () {
    $empty = SpreadsheetFactory::xlsx([['MODULUAK ETA IKASKETA EMAITZAK'], ['nothing here']]);

    expect(fn () => app(OutcomesXlsxParser::class)->parse($empty))->toThrow(ImportFileRejected::class)
        ->and(fn () => app(OutcomesXlsxParser::class)->parse(base_path('tests/Fixtures/listado_informePracticasEspecSinObs-Motza.xls')))
        ->toThrow(ImportFileRejected::class);
});
