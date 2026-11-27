<?php

namespace App\Domain\Imports\Apply;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Imports\Enums\ImportRowStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportRows;

/**
 * Applies an IE catalogue import (RF-CAT-02/03): upsert by cycle + module number + IE number;
 * what is missing is deactivated, never deleted (plans keep their snapshots, RF-CAT-05).
 */
final class ApplyOutcomesImport
{
    /**
     * @return array<string, int>
     */
    public function __invoke(ImportRun $run): array
    {
        $counters = ['created' => 0, 'updated' => 0, 'deactivated' => 0, 'unchanged' => 0, 'discarded' => 0, 'failed' => 0];
        $cycleId = (int) $run->cycle_id;

        $rows = $run->rows()->get();
        // Modules first, so that their IE can find them.
        $ordered = $rows->sortBy(fn (ImportRow $r): int => ($r->payload['data']['type'] ?? '') === 'module' ? 0 : 1)->values();

        foreach ($ordered as $row) {
            $decision = ImportRows::decision($row);
            if ($decision !== ImportRows::APPLY) {
                [$status, $counter] = match ($decision) {
                    ImportRows::NOOP => [ImportRowStatus::Applied, 'unchanged'],
                    ImportRows::DISCARD => [ImportRowStatus::Discarded, 'discarded'],
                    default => [ImportRowStatus::Failed, 'failed'],
                };
                $row->update(['status' => $status]);
                $counters[$counter]++;

                continue;
            }

            /** @var array<string, mixed> $data */
            $data = $row->payload['data'];
            $deactivate = ($row->payload['generated'] ?? false) === true;

            if ($data['type'] === 'module') {
                $model = Module::query()->firstOrNew(['cycle_id' => $cycleId, 'number' => (int) $data['number']]);
                $created = ! $model->exists;
                $model->fill($deactivate ? ['active' => false] : ['name' => (string) $data['name'], 'active' => true])->save();
            } else {
                $module = Module::query()->firstOrCreate(
                    ['cycle_id' => $cycleId, 'number' => (int) $data['module_number']],
                    ['name' => '—', 'active' => true],
                );
                $model = LearningOutcome::query()->firstOrNew(['module_id' => $module->id, 'number' => (int) $data['number']]);
                $created = ! $model->exists;
                $model->fill($deactivate ? ['active' => false] : ['text_eu' => (string) $data['text'], 'active' => true])->save();
            }

            $row->update(['status' => ImportRowStatus::Applied, 'target_type' => $model::class, 'target_id' => $model->id]);
            $counters[$deactivate ? 'deactivated' : ($created ? 'created' : 'updated')]++;
        }

        return $counters;
    }
}
