<?php

use App\Domain\Shared\Normalizers\CompanyName;

it('removes the legal form and folds the name (A-9)', function (string $raw, string $expected) {
    expect(CompanyName::normalize($raw))->toBe($expected);
})->with([
    ['Talleres Pérez, S.L.', 'talleres perez'],
    ['TALLERES PEREZ SL', 'talleres perez'],
    ['Ulma Packaging S. Coop.', 'ulma packaging'],
    ['ACME S.COOP.', 'acme'],
    ['Acme Sociedad Cooperativa', 'acme'],
    ['Foo, S.A.U.', 'foo'],
    ['Bar S.L.L.', 'bar'],
    ['Baz S.L.U', 'baz'],
    ['Ejemplo Sociedad Limitada', 'ejemplo'],
    ['Ejemplo Sociedad Anónima', 'ejemplo'],
    ['Qux S.A.', 'qux'],
    ['Zeta C.B.', 'zeta'],
    ['SL Innovación SL', 'sl innovacion'],
    ['Koop. Elkartea  S.Coop', 'koop elkartea'],
    ['Plain Name', 'plain name'],
]);

it('matches the same company written differently', function () {
    expect(CompanyName::normalize('Industrias Arrasate, S.Coop.'))
        ->toBe(CompanyName::normalize('INDUSTRIAS ARRASATE S COOP'));
});
