<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Catalog\Enums\TutorCycleOrigin;
use App\Domain\Catalog\Models\TutorCycle;
use App\Domain\Placements\Models\Placement;
use App\Models\User;

/**
 * RF-TUT-05: the cycles of a tutor's current placements are added with origin=auto.
 * An auto cycle stays while the tutor has placements of that cycle and is removed after;
 * manual cycles (managed by the admin) are never touched here.
 */
final class SyncTutorCycles
{
    public function __invoke(User $tutor): void
    {
        /** @var list<int> $inUse */
        $inUse = Placement::query()
            ->where('tutor_id', $tutor->id)
            ->distinct()
            ->pluck('cycle_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $existing = TutorCycle::query()->where('user_id', $tutor->id)->pluck('cycle_id')->map(fn (mixed $id): int => (int) $id)->all();

        foreach (array_diff($inUse, $existing) as $cycleId) {
            TutorCycle::query()->create([
                'user_id' => $tutor->id,
                'cycle_id' => $cycleId,
                'origin' => TutorCycleOrigin::Auto,
            ]);
        }

        TutorCycle::query()
            ->where('user_id', $tutor->id)
            ->where('origin', TutorCycleOrigin::Auto->value)
            ->whereNotIn('cycle_id', $inUse === [] ? [0] : $inUse)
            ->delete();
    }
}
