<?php

namespace App\Console\Commands;

use App\Domain\Identity\Actions\ExpireStudentInvitations;
use Illuminate\Console\Command;

/** Spec §6.4: daily (routes/console.php). */
class ExpireInvitationsCommand extends Command
{
    protected $signature = 'dual:expire-invitations';

    protected $description = 'Mark student access links older than 7 days as expired';

    public function handle(ExpireStudentInvitations $expire): int
    {
        $count = $expire();
        $this->info("Placements marked as expired: {$count}");

        return self::SUCCESS;
    }
}
