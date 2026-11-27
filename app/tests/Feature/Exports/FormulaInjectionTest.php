<?php

use App\Domain\Placements\Exports\PlacementsExport;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\PlacementFilters;
use App\Models\User;
use App\Support\Spreadsheet\SafeCell;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/*
| M2 · ADR-0017: text that starts with = + - @ TAB or CR is never written as a formula in the
| files the app exports (Excel of the list, CSV of import errors).
*/

it('neutralises formula-like text', function (string $in, string $out) {
    expect(SafeCell::text($in))->toBe($out);
})->with([
    ['=HYPERLINK("http://x")', "'=HYPERLINK(\"http://x\")"],
    ['+34 600', "'+34 600"],
    ['-1+1', "'-1+1"],
    ['@SUM(A1)', "'@SUM(A1)"],
    ["\tcmd", "'\tcmd"],
    ["\rcmd", "'\rcmd"],
    ['Adibide S.L.', 'Adibide S.L.'],
    ['', ''],
]);

it('never writes a formula in the placements Excel', function () {
    $admin = User::factory()->admin()->create();
    $company = Company::factory()->create(['name' => '=HYPERLINK("http://evil.example","klik")']);
    Placement::factory()->create(['company_id' => $company->id]);

    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, Excel::raw(new PlacementsExport($admin, PlacementFilters::fromArray([])), ExcelType::XLSX));
    $sheet = IOFactory::load($path)->getActiveSheet();
    unlink($path);

    $cell = $sheet->getCell('D2');
    expect($cell->getDataType())->toBe(DataType::TYPE_STRING)
        ->and((string) $cell->getValue())->toStartWith("'=HYPERLINK");
});

it('uses a string value binder that turns formulas into text by default', function () {
    $binder = app(config('excel.value_binder.default'));
    $spreadsheet = new Spreadsheet;
    $cell = $spreadsheet->getActiveSheet()->getCell('A1');
    $binder->bindValue($cell, '=1+1');

    expect($cell->getDataType())->toBe(DataType::TYPE_STRING);
});
