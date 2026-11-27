<?php

use App\Domain\Shared\Normalizers\CycleName;

it('normalises cycle names for alias lookup', function (string $raw, string $expected) {
    expect(CycleName::normalize($raw))->toBe($expected);
})->with([
    ['Programación De La Producción En Fabricac. Mecánic', 'programacion de la produccion en fabricac mecanic'],
    ['  Web Aplikazioen   Garapena ', 'web aplikazioen garapena'],
    ['Automatización Y Robótica Industrial', 'automatizacion y robotica industrial'],
]);

it('extracts the cycle code from the IE file name (RF-CAT-01)', function (string $file, ?string $code) {
    expect(CycleName::codeFromIeFileName($file))->toBe($code);
})->with([
    ['IE_Ziklo_WAG.xlsx', 'WAG'],
    ['/tmp/uploads/ie_ziklo_wag.XLSX', 'WAG'],
    ['IE_Ziklo_MEK2.xlsx', 'MEK2'],
    ['datosAlumnos.xlsm', null],
]);
