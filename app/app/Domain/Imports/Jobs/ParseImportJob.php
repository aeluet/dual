<?php

namespace App\Domain\Imports\Jobs;

use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportPipeline;
use App\Domain\Imports\Support\ImportRows;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Step 1 of an import (ADR-06, SEC-19): read the uploaded file in the queue and build the preview rows.
 * Nothing outside import_runs/import_rows is written.
 */
final class ParseImportJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly int $runId) {}

    public function handle(ImportPipeline $pipeline): void
    {
        $run = ImportRun::query()->find($this->runId);
        if ($run === null || $run->status !== ImportRunStatus::Uploaded) {
            return;
        }

        $run->update(['status' => ImportRunStatus::Parsing, 'failure' => null]);

        try {
            $path = Storage::disk((string) config('dual.imports.disk', 'imports'))->path((string) $run->stored_path);
            $result = $pipeline->parse($run->kind, $path);

            DB::transaction(function () use ($pipeline, $run, $result): void {
                $run->summary = $result->meta;
                $run->save();
                $pipeline->preview($run, $result);
                ImportRows::refreshSummary($run);
                $run->update(['status' => ImportRunStatus::Parsed, 'parsed_at' => CarbonImmutable::now()]);
            });
        } catch (ImportFileRejected $e) {
            $run->update([
                'status' => ImportRunStatus::Failed,
                'failure' => $e->translationKey(),
                'summary' => ['rejected' => $e->params],
            ]);
            SecurityLog::event('import_rejected', ['import_run_id' => $run->id, 'kind' => $run->kind->value, 'reason' => $e->reason]);
        } catch (Throwable $e) {
            $run->update(['status' => ImportRunStatus::Failed, 'failure' => 'imports.rejected.unexpected']);
            report($e);
        }
    }
}
