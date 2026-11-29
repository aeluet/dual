<?php

namespace App\Console\Commands;

use App\Domain\Placements\Models\Placement;
use App\Domain\Retention\Actions\PurgeCandidates;
use App\Domain\Retention\Actions\PurgeExpiredData;
use App\Domain\Retention\Enums\PurgeRunMode;
use App\Domain\Retention\Enums\PurgeRunStatus;
use App\Domain\Retention\Models\PurgeRun;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

/**
 * RF-RET-02 · `dual:purge` (ADR-0021). BLOCKED until the DPO minutes (C-6, C-7, P-5):
 *
 *  - without config('dual.features.purge') only `--dry-run` runs: it lists what would be deleted
 *    (ids, cycle, year, counts — never names or DNIs) and changes no data;
 *  - with the flag, the FIRST real run also needs `--confirm-first-run`;
 *  - only placements whose purge notice is at least notice_days old are purged (RF-RET-03);
 *  - every run (and every refusal) goes to the `security` log and to purge_runs (counts only).
 *
 * `--recompute-dates` recomputes every purge_after (after changing the P-5 anchor) and exits.
 */
class PurgeCommand extends Command
{
    protected $signature = 'dual:purge
        {--dry-run : List what would be deleted without touching anything}
        {--confirm-first-run : Required for the first real purge (C-6)}
        {--recompute-dates : Recompute purge_after for every placement and exit}';

    protected $description = 'Delete the data whose retention period has expired (RF-RET-02)';

    public function handle(PurgeCandidates $candidates, PurgeExpiredData $purge): int
    {
        $today = CarbonImmutable::today();

        if ((bool) $this->option('recompute-dates')) {
            $changed = $candidates->recomputeAll();
            SecurityLog::event('purge_dates_recomputed', ['changed' => $changed]);
            $this->info("purge_after recomputed: {$changed} placement(s) changed.");

            return self::SUCCESS;
        }

        if ((bool) $this->option('dry-run')) {
            return $this->dryRun($candidates, $purge, $today);
        }

        if (! (bool) config('dual.features.purge')) {
            SecurityLog::event('purge_refused', ['reason' => 'feature_disabled']);
            $this->error('The purge is disabled (dual.features.purge = false, pending the DPO). Only --dry-run is allowed.');

            return self::FAILURE;
        }

        if (! PurgeRun::hasRealRun() && ! (bool) $this->option('confirm-first-run')) {
            SecurityLog::event('purge_refused', ['reason' => 'first_run_not_confirmed']);
            $this->error('This would be the first real purge: run it by hand with --confirm-first-run (C-6).');

            return self::FAILURE;
        }

        return $this->realRun($candidates, $purge, $today);
    }

    private function dryRun(PurgeCandidates $candidates, PurgeExpiredData $purge, CarbonImmutable $today): int
    {
        $run = PurgeRun::query()->create([
            'mode' => PurgeRunMode::DryRun, 'status' => PurgeRunStatus::Running, 'run_on' => $today, 'started_at' => now(),
        ]);

        $eligible = $candidates->eligible($today)->with(['cycle', 'academicYear'])->orderBy('purge_after')->orderBy('id')->get();
        $totals = [];
        $rows = [];
        foreach ($eligible as $placement) {
            foreach ($purge->inventory($placement) as $key => $n) {
                $totals[$key] = ($totals[$key] ?? 0) + $n;
            }
            $rows[] = [
                $placement->id,
                $placement->cycle->code ?? '',
                $placement->academicYear->code ?? '',
                $placement->purge_after?->toDateString(),
                $placement->purge_notified_at?->toDateString(),
            ];
        }
        $awaiting = $candidates->awaitingNotice($today)->count();
        $imports = $purge->purgeStaleImports($today, dryRun: true);
        $missing = Placement::query()->whereNull('purge_after')->count();

        $this->info('DRY RUN · nothing is deleted. Purge enabled: '.((bool) config('dual.features.purge') ? 'yes' : 'no (pending DPO)'));
        $this->line('Placements that would be purged: '.count($rows));
        if ($rows !== []) {
            $this->table(['placement', 'cycle', 'year', 'purge_after', 'notified_at'], $rows);
            $this->table(['what', 'count'], array_map(null, array_keys($totals), array_values($totals)));
        }
        $this->line("Expired but waiting for the {$this->noticeDays()}-day notice: {$awaiting}");
        $this->line("Old student import runs that would be deleted: {$imports}");
        $this->line("Placements without purge_after (computed on the next real run or notice): {$missing}");

        $summary = $totals + ['awaiting_notice' => $awaiting, 'import_runs' => $imports, 'missing_dates' => $missing];
        $run->update(['status' => PurgeRunStatus::Finished, 'candidates' => count($rows), 'summary' => $summary, 'finished_at' => now()]);
        SecurityLog::event('purge_dry_run', ['run_id' => $run->id, 'candidates' => count($rows)] + $summary);

        return self::SUCCESS;
    }

    private function realRun(PurgeCandidates $candidates, PurgeExpiredData $purge, CarbonImmutable $today): int
    {
        $filled = $candidates->fillMissingDates();
        $count = $candidates->eligible($today)->count();
        $run = PurgeRun::query()->create([
            'mode' => PurgeRunMode::Real, 'status' => PurgeRunStatus::Running, 'run_on' => $today,
            'candidates' => $count, 'started_at' => now(),
        ]);
        SecurityLog::event('purge_started', ['run_id' => $run->id, 'candidates' => $count, 'dates_filled' => $filled, 'first_run' => (bool) $this->option('confirm-first-run')]);

        try {
            $result = $purge($today);
        } catch (Throwable $e) {
            $run->update(['status' => PurgeRunStatus::Failed, 'finished_at' => now()]);
            SecurityLog::event('purge_failed', ['run_id' => $run->id, 'error' => $e::class]);

            throw $e;
        }

        $summary = $result['counts'] + ['failed' => $result['failed']];
        $run->update([
            'status' => $result['failed'] > 0 ? PurgeRunStatus::Failed : PurgeRunStatus::Finished,
            'purged' => $result['purged'],
            'summary' => $summary,
            'finished_at' => now(),
        ]);
        SecurityLog::event('purge_run', ['run_id' => $run->id, 'purged' => $result['purged']] + $summary);

        $this->info("Purged placements: {$result['purged']} (failed: {$result['failed']}).");
        if ($result['counts'] !== []) {
            $this->table(['what', 'count'], array_map(null, array_keys($result['counts']), array_values($result['counts'])));
        }

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function noticeDays(): int
    {
        return PurgeCandidates::noticeDays();
    }
}
