<?php

namespace App\Domain\Identity\Support;

use App\Domain\Identity\Models\Invitation;

/**
 * Result of InviteUser. The plain URL exists only in memory and in the email.
 */
final readonly class IssuedInvitation
{
    public function __construct(
        public Invitation $invitation,
        public string $url,
    ) {}
}
