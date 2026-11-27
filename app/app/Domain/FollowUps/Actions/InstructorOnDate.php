<?php

namespace App\Domain\FollowUps\Actions;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use Carbon\CarbonImmutable;

/**
 * RF-INS-03: the instructor in force on a date, from the history placement_instructors
 * (from_date ≤ date ≤ to_date, open row = to_date null). On a change day both rows match
 * (ChangeInstructor closes the old one on the same day): the newest wins.
 *
 * A date earlier than the whole history (the instructor was typed in after the meeting)
 * falls back to the first instructor of the placement: it is the person known from the start.
 */
final class InstructorOnDate
{
    public function __invoke(Placement|int $placement, CarbonImmutable $date): ?int
    {
        $placementId = $placement instanceof Placement ? $placement->id : $placement;
        $day = $date->toDateString();

        $inForce = PlacementInstructor::query()
            ->where('placement_id', $placementId)
            ->whereDate('from_date', '<=', $day)
            ->where(fn ($q) => $q->whereNull('to_date')->orWhereDate('to_date', '>=', $day))
            ->orderByDesc('from_date')->orderByDesc('id')
            ->value('instructor_id');

        if ($inForce !== null) {
            return (int) $inForce;
        }

        $first = PlacementInstructor::query()
            ->where('placement_id', $placementId)
            ->whereDate('from_date', '>', $day)
            ->orderBy('from_date')->orderBy('id')
            ->value('instructor_id');

        return $first !== null ? (int) $first : null;
    }
}
