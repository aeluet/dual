<?php

namespace App\Domain\Imports\Actions;

use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRowResolution;
use App\Domain\Imports\Enums\ImportRowStatus;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Preview\BuildCalendarPreview;
use App\Domain\Imports\Support\ImportRows;
use App\Domain\Placements\Models\Placement;

/**
 * A decision of the admin on one preview row (RF-IMP-05/07, RF-CAL-03): update / discard / link / match,
 * or null to undo. Only the resolutions that make sense for the row are accepted.
 */
final class ResolveImportRow
{
    public function __invoke(ImportRow $row, ?ImportRowResolution $resolution, ?int $placementId = null): bool
    {
        $row->loadMissing('run');
        if ($row->run?->status !== ImportRunStatus::Parsed || ! in_array($resolution, self::allowed($row), true)) {
            return false;
        }

        if ($resolution === ImportRowResolution::Match) {
            if ($placementId === null || ! BuildCalendarPreview::optionsQuery($row->payload)->whereKey($placementId)->exists()) {
                return false;
            }
            $row->target_type = Placement::class;
            $row->target_id = $placementId;
        } elseif ($row->action === ImportRowAction::PendingMatch) {
            $row->target_type = null;
            $row->target_id = null;
        }

        $row->resolution = $resolution;
        $row->status = $resolution === null ? ImportRowStatus::Pending : ImportRowStatus::Resolved;
        $row->save();

        ImportRows::refreshSummary($row->run);

        return true;
    }

    /**
     * @return list<ImportRowResolution|null>
     */
    public static function allowed(ImportRow $row): array
    {
        $flags = $row->payload['flags'] ?? [];

        return match ($row->action) {
            ImportRowAction::Create, ImportRowAction::Update, ImportRowAction::Unchanged, ImportRowAction::Deactivate => [null, ImportRowResolution::Discard],
            ImportRowAction::Conflict => isset($flags['manual_student'])
                ? [null, ImportRowResolution::Link, ImportRowResolution::Discard]
                : [null, ImportRowResolution::Update, ImportRowResolution::Discard],
            ImportRowAction::PendingMatch => [null, ImportRowResolution::Match, ImportRowResolution::Discard],
            ImportRowAction::Error => [],
        };
    }
}
