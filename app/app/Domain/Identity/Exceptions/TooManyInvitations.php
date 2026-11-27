<?php

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

final class TooManyInvitations extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many invitations sent.');
    }
}
