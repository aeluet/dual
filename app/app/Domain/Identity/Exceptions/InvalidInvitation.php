<?php

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

final class InvalidInvitation extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct("Invalid invitation: {$reason}");
    }

    /** Translation key for the user-facing message. */
    public function messageKey(): string
    {
        return 'identity.invitation.invalid.'.$this->reason;
    }
}
