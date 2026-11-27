<?php

namespace App\Domain\Shared\Security;

use App\Domain\Shared\Normalizers\Dni;
use RuntimeException;

/**
 * Blind index for DNI/NIE (ADR-12, SEC-12): HMAC-SHA256 of the normalised
 * value with a dedicated key, so rotating APP_KEY never breaks uniqueness.
 */
final class DniHasher
{
    private string $key;

    public function __construct(?string $key = null)
    {
        $key ??= (string) config('dual.security.dni_hash_key');

        if ($key === '') {
            throw new RuntimeException('DNI_HASH_KEY is not configured.');
        }

        $this->key = str_starts_with($key, 'base64:')
            ? (string) base64_decode(substr($key, 7), true)
            : $key;
    }

    public function hash(string $dni): string
    {
        return hash_hmac('sha256', Dni::normalize($dni), $this->key);
    }
}
