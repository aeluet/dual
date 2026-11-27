<?php

namespace App\Domain\Imports\Apply;

use App\Domain\Imports\Enums\ImportRowStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Preview\BuildCalendarPreview;
use App\Domain\Imports\Support\ImportRows;
use App\Domain\Placements\Models\Placement;

/**
 * Applies the calendar import (RF-CAL-04): the periods of every affected placement are REPLACED by the
 * ones in the file (periods are not edited by hand in Intentsiboa). Runs inside ApplyImportJob's transaction.
 */
final class ApplyCalendarImport
{
    /**
     * @return array<string, int>
     */
    public function __invoke(ImportRun $run): array
    {
        $counters = ['placements' => 0, 'periods' => 0, 'unchanged' => 0, 'discarded' => 0, 'failed' => 0];

        $run->rows()->get()->each(function (ImportRow $row) use (&$counters): void {
            $decision = ImportRows::decision($row);

            if ($decision !== ImportRows::APPLY) {
                [$status, $counter] = match ($decision) {
                    ImportRows::NOOP => [ImportRowStatus::Applied, 'unchanged'],
                    ImportRows::DISCARD => [ImportRowStatus::Discarded, 'discarded'],
                    default => [ImportRowStatus::Failed, 'failed'],
                };
                $row->update(['status' => $status]);
                $counters[$counter]++;

                return;
            }

            $placementId = $row->target_id ?? ($row->payload['placement_id'] ?? null);
            $placement = Placement::query()->findOrFail((int) $placementId);

            /** @var list<array<string, mixed>> $periods */
            $periods = $row->payload['data']['periods'] ?? [];

            $placement->periods()->delete();
            foreach ($periods as $period) {
                $placement->periods()->create(array_intersect_key($period, array_flip(BuildCalendarPreview::PERIOD_FIELDS)));
            }

            $row->update(['status' => ImportRowStatus::Applied, 'target_type' => Placement::class, 'target_id' => $placement->id]);
            $counters['placements']++;
            $counters['periods'] += count($periods);
        });

        return $counters;
    }
}
