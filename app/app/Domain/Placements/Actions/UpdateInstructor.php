<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Support\InstructorData;

/**
 * RF-INS-01: corrects the details of an instructor (typos, new phone...). Changing the
 * PERSON is ChangeInstructor, so the history is kept. Logged by activitylog (no phone).
 */
final class UpdateInstructor
{
    public function __invoke(Instructor $instructor, InstructorData $data): Instructor
    {
        $instructor->fill($data->attributes());
        $instructor->save();

        return $instructor;
    }
}
