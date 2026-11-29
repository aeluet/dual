<?php

namespace App\Console\Commands;

use App\Domain\Retention\Actions\NotifyUpcomingPurge;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * RF-RET-03 · daily (routes/console.php): tells the admins which placements will be purged in
 * notice_days. Only while the purge is enabled: with the flag off (pending DPO) nothing is going
 * to be deleted, so nobody is told so (the admin screen shows the list anyway).
 */
class PurgeNoticeCommand extends Command
{
    protected $signature = 'dual:purge-notice';

    protected $description = 'Notify the admins of the placements that will be purged (RF-RET-03)';

    public function handle(NotifyUpcomingPurge $notify): int
    {
        if (! (bool) config('dual.features.purge')) {
            $this->info('The purge is disabled (pending the DPO): no notice sent.');

            return self::SUCCESS;
        }

        $this->info('Placements notified: '.$notify(CarbonImmutable::today()));

        return self::SUCCESS;
    }
}
