<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Placements\Actions\RefreshStatuses;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Actions\SyncPlacementTasks;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;

/**
 * A-3 data migration: switching features.planning on in a running year. For every complete
 * placement that is not withdrawn or closed it
 *   1. creates the plan task (SyncPlacementTasks: TaskRules generates it with the flag on,
 *      and closes it straight away when the plan is already active), and
 *   2. re-derives the statuses (started placements without an active plan → plan_pendiente).
 * Idempotent: running it twice creates nothing new. Does nothing while the flag is off.
 *
 * Run by the data migration 2026_12_11_100002 and by `php artisan dual:enable-planning`.
 */
final class EnablePlanning
{
    public function __construct(
        private readonly SyncPlacementTasks $syncTasks,
        private readonly RefreshStatuses $refreshStatuses,
    ) {}

    /** @return array{placements: int, tasks: int, statuses: int} */
    public function __invoke(bool $dryRun = false): array
    {
        if (! (bool) config('dual.features.planning')) {
            return ['placements' => 0, 'tasks' => 0, 'statuses' => 0];
        }

        $placements = 0;
        $tasks = 0;
        Placement::query()
            ->whereNotNull('completed_at')
            ->whereNull('withdrawn_on')
            ->whereNotIn('status', [PlacementStatus::Closed->value, PlacementStatus::Withdrawn->value])
            ->whereDoesntHave('tasks', fn ($q) => $q->where('type', TaskType::Plan->value))
            ->chunkById(200, function ($chunk) use ($dryRun, &$placements, &$tasks): void {
                foreach ($chunk as $placement) {
                    $placements++;
                    if (! $dryRun) {
                        $tasks += ($this->syncTasks)($placement);
                    }
                }
            });

        $statuses = ($this->refreshStatuses)(dryRun: $dryRun);

        return ['placements' => $placements, 'tasks' => $dryRun ? 0 : $tasks, 'statuses' => $statuses];
    }

    /** Placements that still lack the plan task (for the command's report). */
    public static function pending(): int
    {
        return Placement::query()
            ->whereNotNull('completed_at')
            ->whereNull('withdrawn_on')
            ->whereNotIn('status', [PlacementStatus::Closed->value, PlacementStatus::Withdrawn->value])
            ->whereDoesntHave('tasks', fn ($q) => $q->where('type', TaskType::Plan->value))
            ->count();
    }
}
