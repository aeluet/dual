<?php

namespace App\Domain\Imports\Actions;

use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Jobs\ParseImportJob;
use App\Domain\Imports\Models\ImportRun;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stores an uploaded Excel on the private `imports` disk under a random name (SEC-17/18),
 * opens the ImportRun and queues the parsing (SEC-19). The original name is kept only for display.
 */
final class StartImport
{
    public function __invoke(UploadedFile $file, ImportKind $kind, User $user, ?int $cycleId = null): ImportRun
    {
        $extension = Str::lower($file->getClientOriginalExtension());
        $stored = $file->storeAs('', Str::uuid()->toString().'.'.$extension, (string) config('dual.imports.disk', 'imports'));

        $run = ImportRun::query()->create([
            'kind' => $kind,
            'user_id' => $user->id,
            'cycle_id' => $cycleId,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 200, ''),
            'stored_path' => $stored === false ? null : $stored,
            'status' => ImportRunStatus::Uploaded,
            'summary' => [],
        ]);

        SecurityLog::event('import_uploaded', ['import_run_id' => $run->id, 'kind' => $kind->value, 'cycle_id' => $cycleId]);

        ParseImportJob::dispatch($run->id);

        return $run;
    }
}
