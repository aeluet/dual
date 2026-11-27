<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Events\InstructorAssigned;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Support\InstructorData;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * RF-INS-01/02: sets the current instructor of a placement. The open history row is closed
 * (to_date = the day before the new one starts, or the same day if both start today) and
 * a new one is opened, so follow-ups and the evaluation can find the instructor on a date.
 *
 * $instructor: an existing instructor of the placement's company, or the data of a new one
 * (created on that company).
 */
final class ChangeInstructor
{
    public function __invoke(Placement $placement, Instructor|InstructorData $instructor, ?User $by = null, ?CarbonImmutable $from = null): PlacementInstructor
    {
        if ($placement->company_id === null) {
            throw new DomainException('A placement without company cannot have an instructor.');
        }

        $from ??= CarbonImmutable::today();

        $assignment = DB::transaction(function () use ($placement, $instructor, $by, $from): PlacementInstructor {
            if ($instructor instanceof InstructorData) {
                $instructor = Instructor::query()->create(['company_id' => $placement->company_id] + $instructor->attributes());
            } elseif ($instructor->company_id !== $placement->company_id) {
                throw new DomainException('The instructor belongs to another company.');
            }

            $open = PlacementInstructor::query()->where('placement_id', $placement->id)->whereNull('to_date')->get();
            if ($open->count() === 1 && $open->first()?->instructor_id === $instructor->id) {
                return $open->first();
            }

            foreach ($open as $row) {
                $row->to_date = $row->from_date->lt($from) ? $from->subDay() : $from;
                $row->save();
            }

            return PlacementInstructor::query()->create([
                'placement_id' => $placement->id,
                'instructor_id' => $instructor->id,
                'from_date' => $from,
                'changed_by' => $by?->id,
            ]);
        });

        if ($assignment->wasRecentlyCreated) {
            InstructorAssigned::dispatch($placement, $assignment);
        }

        return $assignment;
    }
}
