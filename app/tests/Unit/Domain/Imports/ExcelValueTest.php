<?php

use App\Domain\Imports\Support\ExcelValue;

it('parses the date formats of the three files', function (?string $raw, string|false|null $expected) {
    expect(ExcelValue::date($raw))->toBe($expected);
})->with([
    ['2026-06-17 00:00:00.0', '2026-06-17'],
    ['2026-06-17 00:00:00', '2026-06-17'],
    ['2026-06-17', '2026-06-17'],
    ['2026/09/01', '2026-09-01'],
    ['01/09/2026', '2026-09-01'],
    ['46266', '2026-09-01'],      // Excel serial date
    ['0', null],                  // "0" = empty (spec §7.1)
    ['', null],
    [null, null],
    ['   ', null],
    ['2026-02-30', false],        // impossible date
    ['mañana', false],
]);

it('reads "0" and blanks as empty', function (?string $raw, ?string $expected) {
    expect(ExcelValue::text($raw))->toBe($expected);
})->with([
    ['0', null],
    ['', null],
    [' ', null],
    [null, null],
    ['  ULMA  PACKAGING ', 'ULMA PACKAGING'],
    ['00', '00'],
]);

it('reads yes/no flags', function (?string $raw, bool $expected) {
    expect(ExcelValue::yes($raw))->toBe($expected);
})->with([
    ['Sí', true], ['SI', true], ['si', true], ['S', true], ['X', true], ['1', true], ['Bai', true],
    ['No', false], ['0', false], ['', false], [null, false], ['Ez', false],
]);

it('reads integers', function (?string $raw, int|false|null $expected) {
    expect(ExcelValue::integer($raw))->toBe($expected);
})->with([
    ['128', 128], ['1.0', 1], ['0', 0], ['', null], [null, null], ['abc', false], ['1.5', false],
]);

it('reads decimals and times', function () {
    expect(ExcelValue::decimal('3'))->toBe('3.00')
        ->and(ExcelValue::decimal('7,5'))->toBe('7.50')
        ->and(ExcelValue::decimal(''))->toBeNull()
        ->and(ExcelValue::decimal('x'))->toBeFalse()
        ->and(ExcelValue::time('8:00'))->toBe('08:00')
        ->and(ExcelValue::time('14:30'))->toBe('14:30')
        ->and(ExcelValue::time('0.5'))->toBe('12:00')     // Excel time fraction
        ->and(ExcelValue::time(''))->toBeNull()
        ->and(ExcelValue::time('25:00'))->toBeFalse();
});
