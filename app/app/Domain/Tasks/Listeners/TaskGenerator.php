<?php

namespace App\Domain\Tasks\Listeners;

use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Tasks\Actions\SyncPlacementTasks;

/**
 * RF-TAR-01: generates the tasks when a placement becomes complete (spec §8.1).
 * Auto-discovered. Idempotent: the event may fire again after incomplete → complete.
 */
final class TaskGenerator
{
    public function __construct(private readonly SyncPlacementTasks $sync) {}

    public function handle(PlacementBecameComplete $event): void
    {
        ($this->sync)($event->placement->refresh());
    }
}
