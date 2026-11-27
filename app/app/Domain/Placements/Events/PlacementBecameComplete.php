<?php

namespace App\Domain\Placements\Events;

use App\Domain\Placements\Models\Placement;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired once when IsComplete turns true (spec §8.1, RF-TAR-01).
 * It can fire again if a placement becomes incomplete and complete again
 * (e.g. tutor removed and re-assigned): listeners MUST be idempotent.
 * Listener expected: Tasks\TaskGenerator (E8).
 */
final class PlacementBecameComplete implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Placement $placement) {}
}
