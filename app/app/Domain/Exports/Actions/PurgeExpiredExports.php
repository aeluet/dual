<?php

namespace App\Domain\Exports\Actions;

use App\Domain\Exports\Enums\ExportStatus;
use App\Domain\Exports\Models\DataExport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * E16 (ADR-0021): deletes the files of the exports whose expiry has passed and marks them as
 * expired (the row stays as part of the audit trail). Also cleans pending/failed rows' files.
 * Run hourly by `dual:purge-exports`.
 */
final class PurgeExpiredExports
{
    public function __construct(private readonly AuditExport $audit) {}

    /** @return int exports expired */
    public function __invoke(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();

        $expired = DataExport::query()
            ->with('user')
            ->where('status', ExportStatus::Ready->value)
            ->where('expires_at', '<=', $now)
            ->orderBy('id')
            ->get();

        foreach ($expired as $export) {
            if ($export->path !== null) {
                Storage::disk($export->disk)->delete($export->path);
            }
            $export->forceFill(['status' => ExportStatus::Expired, 'path' => null])->save();
            ($this->audit)('export_expired', $export->user, $export->kind, [], $export);
        }

        return $expired->count();
    }
}
