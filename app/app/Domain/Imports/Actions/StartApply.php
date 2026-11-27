<?php

namespace App\Domain\Imports\Actions;

use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Jobs\ApplyImportJob;
use App\Domain\Imports\Models\ImportRun;

/**
 * Confirmed by the user (UX-04): move parsed → applying atomically (a double click cannot apply twice)
 * and queue the apply job.
 */
final class StartApply
{
    public function __invoke(ImportRun $run): bool
    {
        $updated = ImportRun::query()
            ->whereKey($run->id)
            ->where('status', ImportRunStatus::Parsed)
            ->update(['status' => ImportRunStatus::Applying, 'failure' => null]);

        if ($updated !== 1) {
            return false;
        }

        ApplyImportJob::dispatch($run->id);

        return true;
    }
}
