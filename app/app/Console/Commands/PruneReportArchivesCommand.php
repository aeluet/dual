<?php

namespace App\Console\Commands;

use App\Domain\Retention\Actions\PruneReportArchives;
use Illuminate\Console\Command;

/** RF-INF-03 · daily: deletes the expired ZIPs of student reports from the private disk. */
class PruneReportArchivesCommand extends Command
{
    protected $signature = 'dual:prune-report-archives';

    protected $description = 'Delete expired report ZIP archives (RF-INF-03)';

    public function handle(PruneReportArchives $prune): int
    {
        $this->info('Archives deleted: '.$prune());

        return self::SUCCESS;
    }
}
