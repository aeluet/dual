<?php

use App\Support\Boot\EnsureRequiredKeys;

it('reports missing or unsafe secrets (SEC-01)', function () {
    expect(EnsureRequiredKeys::problems('base64:a', 'base64:b', 'production', false))->toBe([])
        ->and(EnsureRequiredKeys::problems('', 'base64:b', 'local', false))->toHaveCount(1)
        ->and(EnsureRequiredKeys::problems('base64:a', '', 'local', false))->toHaveCount(1)
        ->and(EnsureRequiredKeys::problems('base64:a', 'base64:a', 'local', false))->toHaveCount(1)
        ->and(EnsureRequiredKeys::problems('base64:a', 'base64:b', 'production', true))->toHaveCount(1)
        ->and(EnsureRequiredKeys::problems('base64:a', 'base64:b', 'local', true))->toBe([]);
});

it('throws on an insecure configuration', function () {
    config(['dual.security.dni_hash_key' => null]);
    EnsureRequiredKeys::check();
})->throws(RuntimeException::class);

it('blocks APP_DEBUG=true in every environment but local and testing (B10)', function (string $env, bool $blocked) {
    expect(EnsureRequiredKeys::problems('base64:a', 'base64:b', $env, true) !== [])->toBe($blocked);
})->with([
    ['production', true],
    ['staging', true],
    ['preprod', true],
    ['local', false],
    ['testing', false],
]);

it('never accepts "*" as trusted proxies outside local/testing (M5)', function (string $env, ?string $proxies, bool $blocked) {
    expect(EnsureRequiredKeys::problems('base64:a', 'base64:b', $env, false, $proxies) !== [])->toBe($blocked);
})->with([
    ['production', '*', true],
    ['production', '**', true],
    ['production', '10.0.0.1, *', true],
    ['staging', '*', true],
    ['production', '10.0.0.1,10.0.0.2', false],
    ['production', null, false],
    ['local', '*', false],
]);
