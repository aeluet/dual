<?php

namespace App\Console\Commands;

use App\Domain\Exports\Actions\PurgeExpiredExports;
use Illuminate\Console\Command;

/** E16 (ADR-0021): hourly (routes/console.php). */
class PurgeExportsCommand extends Command
{
    protected $signature = 'dual:purge-exports';

    protected $description = 'Delete the generated Excel exports whose expiry has passed';

    public function handle(PurgeExpiredExports $purge): int
    {
        $count = $purge();
        $this->info("Exports expired: {$count}");

        return self::SUCCESS;
    }
}
