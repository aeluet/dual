<?php

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * E16 · RF-AUT-09: an SSO login that cannot be linked to an account. The reason goes to the
 * security log only; the user always sees the same generic message (no account enumeration).
 */
final class SsoLoginRefused extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly ?int $userId = null)
    {
        parent::__construct('SSO login refused: '.$reason);
    }
}
