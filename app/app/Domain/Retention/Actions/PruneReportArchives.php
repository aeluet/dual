<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Retention\Models\ReportArchive;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Facades\Storage;

/**
 * RF-INF-03: expired report ZIPs are deleted (file and row). Failed or stuck pending rows not
 * touched for ttl_hours + 1 day (a lost job) are deleted too. Daily (routes/console.php).
 */
final class PruneReportArchives
{
    public function __invoke(): int
    {
        $archives = ReportArchive::query()
            ->where(fn ($q) => $q->expired()->orWhere('updated_at', '<', now()->subDay()->subHours((int) config('dual.report_archives.ttl_hours', 72))))
            ->get();

        foreach ($archives as $archive) {
            if ($archive->disk !== null && $archive->path !== null) {
                Storage::disk($archive->disk)->delete($archive->path);
            }
            $archive->delete();
        }

        if ($archives->isNotEmpty()) {
            SecurityLog::event('report_archives_pruned', ['count' => $archives->count()]);
        }

        return $archives->count();
    }
}
