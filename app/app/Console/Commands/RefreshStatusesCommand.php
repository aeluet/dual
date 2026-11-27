<?php

namespace App\Console\Commands;

use App\Domain\Placements\Actions\RefreshStatuses;
use Illuminate\Console\Command;

/**
 * RF-EXP-03, spec §6.4: daily at 06:00 (routes/console.php). Recomputes the status of the
 * placements whose dates moved them into another state.
 */
class RefreshStatusesCommand extends Command
{
    protected $signature = 'dual:refresh-statuses {--dry-run : Only count the placements that would change}';

    protected $description = 'Recompute placement statuses from their dates (RF-EXP-03)';

    public function handle(RefreshStatuses $refresh): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $changed = $refresh(dryRun: $dryRun);

        $this->info(($dryRun ? 'Would change: ' : 'Changed: ').$changed);

        return self::SUCCESS;
    }
}
