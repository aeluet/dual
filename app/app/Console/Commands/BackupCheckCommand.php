<?php

namespace App\Console\Commands;

use App\Domain\Retention\Support\BackupCheck;
use App\Support\Logging\SecurityLog;
use Illuminate\Console\Command;

/**
 * RF-RET-06 · validates the declared backup configuration (rotation ≤ 35 days, encryption,
 * quarterly restore test). Weekly (routes/console.php); fails when something is off. See
 * docs/backups.md for the procedure itself.
 */
class BackupCheckCommand extends Command
{
    protected $signature = 'dual:backup-check';

    protected $description = 'Check the declared backup rotation, encryption and restore test (RF-RET-06)';

    public function handle(): int
    {
        $results = BackupCheck::run();
        $this->table(['check', 'result', 'detail'], array_map(
            fn (array $r): array => [$r['check'], $r['ok'] ? 'OK' : 'FAIL', $r['detail']],
            $results,
        ));

        $failed = array_values(array_map(fn (array $r): string => $r['check'], array_filter($results, fn (array $r): bool => ! $r['ok'])));
        SecurityLog::event('backup_check', ['failed' => $failed]);

        if ($failed !== []) {
            $this->error('Backup configuration does not meet RF-RET-06: '.implode(', ', $failed));

            return self::FAILURE;
        }

        $this->info('Backup configuration OK (RF-RET-06).');

        return self::SUCCESS;
    }
}
