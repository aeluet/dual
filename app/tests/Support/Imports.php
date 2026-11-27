<?php

namespace Tests\Support;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Imports\Actions\StartApply;
use App\Domain\Imports\Actions\StartImport;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Runs an import end to end with the sync queue of the test suite.
 */
final class Imports
{
    public static function upload(string $path, ImportKind $kind, ?User $user = null, ?Cycle $cycle = null, ?string $name = null): ImportRun
    {
        $user ??= User::factory()->admin()->create();
        $file = new UploadedFile($path, $name ?? basename($path), null, null, true);

        return app(StartImport::class)($file, $kind, $user, $cycle?->id)->refresh();
    }

    public static function apply(ImportRun $run): ImportRun
    {
        app(StartApply::class)($run);

        return $run->refresh();
    }

    public static function fixture(string $name): string
    {
        return base_path('tests/Fixtures/'.$name);
    }
}
