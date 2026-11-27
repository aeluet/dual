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
