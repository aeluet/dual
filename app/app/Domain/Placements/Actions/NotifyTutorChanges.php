<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Notifications\StudentsAssigned;
use App\Domain\Placements\Notifications\StudentsReassigned;
use App\Domain\Placements\Support\TutorChange;
use App\Models\User;

/**
 * RF-TUT-04/06: one email per tutor and batch: "you have N new students" to the new tutor,
 * "N students now have another tutor" to each previous tutor.
 */
final class NotifyTutorChanges
{
    /**
     * @param  iterable<TutorChange>  $changes
     */
    public function __invoke(iterable $changes): void
    {
        $gained = [];
        $lost = [];

        foreach ($changes as $change) {
            if (! $change->changed) {
                continue;
            }
            $gained[$change->newTutorId] = ($gained[$change->newTutorId] ?? 0) + 1;
            if ($change->previousTutorId !== null) {
                $lost[$change->previousTutorId] = ($lost[$change->previousTutorId] ?? 0) + 1;
            }
        }

        $users = User::query()->whereKey(array_keys($gained + $lost))->get()->keyBy('id');

        foreach ($gained as $tutorId => $count) {
            $tutor = $users->get($tutorId);
            $tutor?->notify((new StudentsAssigned($count))->locale($tutor->locale)->afterCommit());
        }

        foreach ($lost as $tutorId => $count) {
            $tutor = $users->get($tutorId);
            $tutor?->notify((new StudentsReassigned($count))->locale($tutor->locale)->afterCommit());
        }
    }
}
