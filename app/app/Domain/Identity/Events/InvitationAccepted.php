<?php

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class InvitationAccepted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Invitation $invitation,
        public readonly User $user,
    ) {}
}
