<?php

namespace App\Console\Commands;

use App\Domain\Digest\Actions\SendWeeklyDigests;
use Illuminate\Console\Command;

/** E16 · RF-TAR-07, spec §6.4: weekly (config('dual.digest'), routes/console.php). */
class SendWeeklyDigestCommand extends Command
{
    protected $signature = 'dual:weekly-digest';

    protected $description = 'Email every tutor a weekly summary of pending tasks, follow-ups and evaluations (once per week)';

    public function handle(SendWeeklyDigests $send): int
    {
        $count = $send();
        $this->info("Weekly digests queued: {$count}");

        return self::SUCCESS;
    }
}
