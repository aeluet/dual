<?php

use App\Domain\Shared\ValueObjects\Grade;
use Illuminate\Support\Facades\App;

/*
| Grade = integer tenths (plan §4.2). Parsing never goes through a float: it truncates
| the text, so "6.99" is 6,9 and "7.8" stored as DECIMAL(3,1) comes back as exactly 78.
*/

it('parses decimal text into tenths, truncating extra decimals', function (string|int $input, int $tenths) {
    expect(Grade::fromDecimal($input)->tenths)->toBe($tenths);
})->with([
    ['0', 0],
    ['0.0', 0],
    ['10', 100],
    ['10.0', 100],
    ['7.8', 78],
    ['7,8', 78],
    ['6.99', 69],
    ['6,99', 69],
    ['5.55', 55],
    [' 8 ', 80],
    ['.5', 5],
    [7, 70],
]);

it('rejects text that is not a 0–10 grade', function (string $input) {
    Grade::fromDecimal($input);
})->throws(InvalidArgumentException::class)->with(['', 'abc', '-1', '10.1', '11', '7.8.1', '1e1']);

it('rejects tenths out of range', function (int $tenths) {
    Grade::fromTenths($tenths);
})->throws(InvalidArgumentException::class)->with([-1, 101]);

it('renders the DECIMAL(3,1) value and the locale format without floats', function () {
    $grade = Grade::fromTenths(78);

    expect($grade->toDecimalString())->toBe('7.8')
        ->and(Grade::fromTenths(100)->toDecimalString())->toBe('10.0')
        ->and(Grade::fromTenths(5)->toDecimalString())->toBe('0.5');

    App::setLocale('es');
    expect($grade->format())->toBe('7,8');
});

it('compares by value', function () {
    expect(Grade::fromTenths(78)->equals(Grade::fromDecimal('7.8')))->toBeTrue()
        ->and(Grade::fromTenths(78)->equals(Grade::fromTenths(79)))->toBeFalse()
        ->and(Grade::fromTenths(78)->whole())->toBe(7);
});
