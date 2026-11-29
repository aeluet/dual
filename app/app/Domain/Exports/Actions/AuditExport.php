<?php

namespace App\Domain\Exports\Actions;

use App\Domain\Exports\Enums\ExportKind;
use App\Domain\Exports\Models\DataExport;
use App\Domain\Exports\Support\ExportFactory;
use App\Models\User;
use App\Support\Logging\SecurityLog;

/**
 * E16 (ADR-0021): every export step goes to the audit log (activity log "exports") and to the
 * `security` channel (SEC-21): requested, generated, downloaded, failed, expired.
 * Only ids, the kind, the row count and the NAMES of the filters — never their values.
 */
final class AuditExport
{
    /** @param  array<string, mixed>  $filters */
    public function __invoke(string $event, User $user, ExportKind $kind, array $filters = [], ?DataExport $export = null, ?int $rows = null): void
    {
        $context = array_filter([
            'export_id' => $export?->id,
            'kind' => $kind->value,
            'filters' => ExportFactory::filterNames($filters),
            'rows' => $rows,
        ], fn (mixed $v): bool => $v !== null);

        $activity = activity('exports')->causedBy($user)->withProperties($context)->event($event);
        if ($export !== null) {
            $activity->performedOn($export);
        }
        $activity->log($event);

        SecurityLog::event($event, $context + ['user_id' => $user->id]);
    }
}
