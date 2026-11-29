<?php

namespace App\Domain\Retention\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * RF-RET-06 / RNF-04 (ADR-0025, docs/backups.md). The app cannot see the real backups, so it
 * checks what the operators DECLARE in config('dual.backups'):
 *  - rotation ≤ 35 days (so a purged record also disappears from the backups);
 *  - backups encrypted;
 *  - a restore test done in the last quarter (restore_test_max_days).
 */
final class BackupCheck
{
    /**
     * @return list<array{check: string, ok: bool, detail: string}>
     */
    public static function run(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $config = (array) config('dual.backups', []);

        $days = (int) ($config['retention_days'] ?? 0);
        $max = (int) ($config['max_retention_days'] ?? 35);
        $maxTest = (int) ($config['restore_test_max_days'] ?? 92);

        $results = [
            [
                'check' => 'rotation',
                'ok' => $days >= 1 && $days <= $max,
                'detail' => "DUAL_BACKUP_RETENTION_DAYS={$days} (1-{$max})",
            ],
            [
                'check' => 'encryption',
                'ok' => (bool) ($config['encrypted'] ?? false),
                'detail' => 'DUAL_BACKUP_ENCRYPTED='.(($config['encrypted'] ?? false) ? 'true' : 'false'),
            ],
        ];

        $raw = $config['last_restore_test'] ?? null;
        $last = null;
        if (is_string($raw) && $raw !== '') {
            try {
                $last = CarbonImmutable::createFromFormat('Y-m-d', $raw)?->startOfDay();
            } catch (Throwable) {
                $last = null;
            }
        }
        $age = $last !== null ? (int) $last->diffInDays($today, false) : null;
        $results[] = [
            'check' => 'restore_test',
            'ok' => $age !== null && $age >= 0 && $age <= $maxTest,
            'detail' => $last === null
                ? 'DUAL_BACKUP_LAST_RESTORE_TEST is not set (Y-m-d)'
                : "last restore test {$last->toDateString()} ({$age} days ago, max {$maxTest})",
        ];

        return $results;
    }
}
