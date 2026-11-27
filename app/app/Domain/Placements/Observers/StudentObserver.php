<?php

namespace App\Domain\Placements\Observers;

use App\Domain\Placements\Actions\SyncCompleteness;
use App\Domain\Placements\Models\Student;

final class StudentObserver
{
    public function __construct(private readonly SyncCompleteness $syncCompleteness) {}

    public function saved(Student $student): void
    {
        if (! $student->wasChanged(['dni_hash', 'first_name', 'last_name_1'])) {
            return;
        }

        foreach ($student->placements()->with('student')->get() as $placement) {
            ($this->syncCompleteness)($placement);
        }
    }
}
