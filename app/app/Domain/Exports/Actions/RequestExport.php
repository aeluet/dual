<?php

namespace App\Domain\Exports\Actions;

use App\Domain\Exports\Enums\ExportKind;
use App\Domain\Exports\Jobs\GenerateExport;
use App\Domain\Exports\Models\DataExport;
use App\Models\User;

/**
 * E16 (ADR-0021): records an export request and generates it in the queue (GenerateExport,
 * encrypted). The caller has already authorised it (DataExportPolicy::create). The requester is
 * told by e-mail when the file is ready and downloads it from "Exportaciones".
 */
final class RequestExport
{
    public function __construct(private readonly AuditExport $audit) {}

    /** @param  array<string, mixed>  $filters */
    public function __invoke(User $user, ExportKind $kind, array $filters = []): DataExport
    {
        $export = DataExport::query()->create([
            'user_id' => $user->id,
            'kind' => $kind,
            'filters' => $filters,
            'disk' => (string) config('dual.exports.disk', 'exports'),
        ]);

        ($this->audit)('export_requested', $user, $kind, $filters, $export);

        GenerateExport::dispatch($export->id)->afterCommit();

        return $export;
    }
}
