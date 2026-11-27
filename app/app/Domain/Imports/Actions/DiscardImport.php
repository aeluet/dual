<?php

namespace App\Domain\Imports\Actions;

use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Models\ImportRun;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Facades\Storage;

/**
 * Throws a preview away: nothing is applied, the file and the parsed rows (personal data) are deleted.
 */
final class DiscardImport
{
    public function __invoke(ImportRun $run): bool
    {
        if (! in_array($run->status, [ImportRunStatus::Parsed, ImportRunStatus::Failed, ImportRunStatus::Uploaded], true)) {
            return false;
        }

        if ($run->stored_path !== null) {
            Storage::disk((string) config('dual.imports.disk', 'imports'))->delete($run->stored_path);
        }

        $run->rows()->delete();
        $run->update(['status' => ImportRunStatus::Discarded, 'stored_path' => null]);

        SecurityLog::event('import_discarded', ['import_run_id' => $run->id, 'kind' => $run->kind->value]);

        return true;
    }
}
