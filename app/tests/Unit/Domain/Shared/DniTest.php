<?php

use App\Domain\Shared\Normalizers\Dni;

it('normalises case, spaces, dots and hyphens', function (string $raw, string $expected) {
    expect(Dni::normalize($raw))->toBe($expected);
})->with([
    ['12345678z', '12345678Z'],
    [' 12.345.678-Z ', '12345678Z'],
    ['x-1234567-l', 'X1234567L'],
    ["12345678\tZ", '12345678Z'],
]);

it('accepts valid DNI and NIE with the right control letter', function (string $value) {
    expect(Dni::isValid($value))->toBeTrue();
})->with(['12345678Z', '00000000T', 'X1234567L', 'Y1234567X', 'Z1234567R', '12345678-z']);

it('rejects invalid identifiers', function (string $value) {
    expect(Dni::isValid($value))->toBeFalse();
})->with(['12345678A', 'X1234567A', '1234567Z', '123456789Z', 'W1234567L', '', '0', 'ABCDEFGHI']);

it('tells DNI from NIE', function () {
    expect(Dni::isNie('X1234567L'))->toBeTrue()
        ->and(Dni::isNie('12345678Z'))->toBeFalse();
});

it('computes the control letter', function () {
    expect(Dni::controlLetter('12345678'))->toBe('Z')
        ->and(Dni::controlLetter('X1234567'))->toBe('L');
});
