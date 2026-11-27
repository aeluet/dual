<?php

namespace App\Domain\Imports\Jobs;

use App\Domain\Catalog\Actions\NotifyCatalogChange;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportPipeline;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Step 2 of an import (ADR-06): apply the confirmed preview in ONE transaction. Either every decided
 * row is written or nothing is. The uploaded file is deleted afterwards (SEC-25: rows keep what is needed).
 * The run must already be in status "applying" (set atomically by StartApply, so it cannot run twice).
 */
final class ApplyImportJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly int $runId) {}

    public function handle(ImportPipeline $pipeline, NotifyCatalogChange $notify): void
    {
        $run = ImportRun::query()->with(['user', 'cycle'])->find($this->runId);
        if ($run === null || $run->status !== ImportRunStatus::Applying) {
            return;
        }

        try {
            $counters = DB::transaction(function () use ($pipeline, $run): array {
                $counters = $pipeline->apply($run);
                $run->summary = array_merge($run->summary ?? [], ['applied' => $counters]);
                $run->status = ImportRunStatus::Applied;
                $run->applied_at = CarbonImmutable::now();
                $run->failure = null;
                $run->save();

                return $counters;
            });
        } catch (Throwable $e) {
            $run->refresh();
            $run->update(['status' => ImportRunStatus::Parsed, 'failure' => 'imports.preview.apply_failed']);
            report($e);

            return;
        }

        $this->deleteFile($run);

        SecurityLog::event('import_applied', ['import_run_id' => $run->id, 'kind' => $run->kind->value] + $counters);

        if ($run->kind === ImportKind::Outcomes && $run->cycle !== null && $run->user instanceof User) {
            $changes = ($counters['created'] ?? 0) + ($counters['updated'] ?? 0) + ($counters['deactivated'] ?? 0);
            if ($changes > 0) {
                $notify($run->cycle, $run->user, 'import', $changes);
            }
        }
    }

    private function deleteFile(ImportRun $run): void
    {
        if ($run->stored_path === null) {
            return;
        }

        Storage::disk((string) config('dual.imports.disk', 'imports'))->delete($run->stored_path);
        $run->update(['stored_path' => null]);
    }
}
