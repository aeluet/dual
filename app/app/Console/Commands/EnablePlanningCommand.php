<?php

namespace App\Console\Commands;

use App\Domain\Planning\Actions\EnablePlanning;
use Illuminate\Console\Command;

/**
 * A-3 / ADR-0018: after switching DUAL_FEATURE_PLANNING on, creates the plan task on the
 * running placements and re-derives their statuses. Idempotent; also run by the data
 * migration 2026_12_11_100002 on deploy.
 */
class EnablePlanningCommand extends Command
{
    protected $signature = 'dual:enable-planning {--dry-run : Only count the placements that would get the plan task}';

    protected $description = 'Create the individual-plan task on running placements (A-3, features.planning)';

    public function handle(EnablePlanning $enable): int
    {
        if (! (bool) config('dual.features.planning')) {
            $this->warn('features.planning is off (DUAL_FEATURE_PLANNING=false): nothing to do.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $result = $enable(dryRun: $dryRun);

        $this->info(sprintf(
            '%sPlacements: %d · plan tasks created: %d · statuses %s: %d',
            $dryRun ? '[dry run] ' : '',
            $result['placements'],
            $result['tasks'],
            $dryRun ? 'that would change' : 'changed',
            $result['statuses'],
        ));

        return self::SUCCESS;
    }
}
