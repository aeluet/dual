<?php

use App\Domain\Shared\Normalizers\PersonName;

it('folds case, accents and whitespace', function (string $raw, string $expected) {
    expect(PersonName::normalize($raw))->toBe($expected);
})->with([
    ['  José   María ', 'jose maria'],
    ['ÍÑIGUEZ', 'iniguez'],
    ['Du Ma,Air', 'du ma, air'],
    ['Du Ma ,  Air', 'du ma, air'],
]);

it('builds the calendar match key "last1 last2, first" (spec §7.2)', function () {
    expect(PersonName::matchKey('Du', 'Ma', 'Air'))->toBe('du ma, air')
        ->and(PersonName::matchKey('Pérez', null, ' Ánder '))->toBe('perez, ander')
        ->and(PersonName::matchKey('Pérez', '', 'Ánder'))->toBe('perez, ander');
});

it('tidies a display name without changing its letters', function () {
    expect(PersonName::clean("  ane   miren\t"))->toBe('ane miren');
});
