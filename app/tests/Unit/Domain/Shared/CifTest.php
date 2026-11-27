<?php

use App\Domain\Shared\Normalizers\Cif;

it('normalises CIF values', function () {
    expect(Cif::normalize(' b-1234567.4 '))->toBe('B12345674');
});

it('accepts valid company CIFs', function (string $value) {
    expect(Cif::isValid($value))->toBeTrue();
})->with([
    'digit control (B)' => 'B12345674',
    'letter control (Q)' => 'Q1234567D',
    'either (G digit)' => 'G12345674',
    'either (G letter)' => 'G1234567D',
]);

it('accepts natural-person NIF/NIE values', function (string $value) {
    expect(Cif::isValid($value))->toBeTrue()
        ->and(Cif::isNaturalPerson($value))->toBeTrue();
})->with(['12345678Z', 'X1234567L', 'K1234567D']);

it('rejects invalid values', function (string $value) {
    expect(Cif::isValid($value))->toBeFalse();
})->with([
    'wrong digit' => 'B12345675',
    'B requires a digit' => 'B1234567D',
    'Q requires a letter' => 'Q12345674',
    'bad NIF letter' => '12345678A',
    'zero placeholder' => '0',
    'empty' => '',
    'too short' => 'B123',
]);

it('detects natural persons by the first character (C-7)', function (string $value, bool $natural) {
    expect(Cif::isNaturalPerson($value))->toBe($natural);
})->with([
    ['12345678Z', true],
    ['X1234567L', true],
    ['Y1234567X', true],
    ['Z1234567R', true],
    ['K1234567D', true],
    ['L1234567D', true],
    ['M1234567D', true],
    ['B12345674', false],
    ['A12345674', false],
]);

it('treats the Excel "0" placeholder as empty', function () {
    expect(Cif::isEmpty('0'))->toBeTrue()
        ->and(Cif::isEmpty(' '))->toBeTrue()
        ->and(Cif::isEmpty(null))->toBeTrue()
        ->and(Cif::isEmpty('B12345674'))->toBeFalse();
});
