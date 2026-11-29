<?php

namespace App\Domain\Reflections\Actions;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Exceptions\ReflectionNotEditable;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionData;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The student saves (draft) or submits the reflection of a month (RF-REF-01…03).
 *
 *  - only while the month is open (ReflectionMonths::isEditable): until its last day;
 *  - submitting needs the three answers and a rating 1-5; a submitted reflection stays submitted
 *    and can still be changed until the end of the month;
 *  - "¿quieres hablar con tu tutor?" = yes on a submitted reflection → one pending
 *    TaskType::ReflectionMeeting task for the current tutor (source = the reflection); answering
 *    "no" again before the tutor acts cancels it (RF-REF-02).
 *
 * The audit trail records the month and ids only, never the content (SEC-21).
 * Authorisation (ReflectionPolicy::create / update) is the caller's.
 */
final class SaveReflection
{
    public function __invoke(Placement $placement, string $month, ReflectionData $data, bool $submit, User $by): StudentReflection
    {
        $now = CarbonImmutable::now();
        if (! ReflectionMonths::isEditable($placement, $month, $now)) {
            throw ReflectionNotEditable::make($month);
        }
        if ($submit && ! $data->isComplete()) {
            throw ReflectionNotEditable::incomplete();
        }

        return DB::transaction(function () use ($placement, $month, $data, $submit, $by, $now): StudentReflection {
            $reflection = StudentReflection::query()
                ->where('placement_id', $placement->id)
                ->where('month', $month)
                ->lockForUpdate()
                ->first() ?? new StudentReflection(['placement_id' => $placement->id, 'month' => $month]);

            $wasSubmitted = $reflection->isSubmitted();
            if ($wasSubmitted && ! $data->isComplete()) {
                // A submitted reflection never goes back to an incomplete state.
                throw ReflectionNotEditable::incomplete();
            }

            $reflection->fill([
                'answers' => $data->answers(),
                'rating' => $data->rating,
                'wants_meeting' => $data->wantsMeeting,
            ]);
            if ($submit && ! $wasSubmitted) {
                $reflection->submitted_at = $now;
            }
            $changed = $reflection->isDirty();
            $reflection->save();

            if ($reflection->isSubmitted()) {
                $this->syncMeetingTask($placement, $reflection, $now);

                if (! $wasSubmitted || $changed) {
                    activity('placements')
                        ->performedOn($placement)
                        ->causedBy($by)
                        ->withProperties([
                            'reflection_id' => $reflection->id,
                            'month' => $reflection->month,
                            'wants_meeting' => $reflection->wants_meeting,
                        ])
                        ->event($wasSubmitted ? 'reflection_updated' : 'reflection_submitted')
                        ->log($wasSubmitted ? 'reflection_updated' : 'reflection_submitted');
                }
            }

            return $reflection;
        });
    }

    private function syncMeetingTask(Placement $placement, StudentReflection $reflection, CarbonImmutable $now): void
    {
        $task = Task::query()
            ->where('placement_id', $placement->id)
            ->where('type', TaskType::ReflectionMeeting->value)
            ->where('source_type', $reflection->getMorphClass())
            ->where('source_id', $reflection->id)
            ->first();

        if (! $reflection->wants_meeting) {
            if ($task !== null && $task->status === TaskStatus::Pending) {
                $task->status = TaskStatus::Cancelled;
                $task->save();
            }

            return;
        }

        if ($task === null) {
            $task = new Task([
                'placement_id' => $placement->id,
                'type' => TaskType::ReflectionMeeting,
                'sequence' => ReflectionMonths::start($reflection->month)->month,
                'due_on' => $now->startOfDay()->addDays((int) config('dual.reflections.meeting_days', 7)),
                'due_on_overridden' => false,
                'assignee_id' => $placement->tutor_id,
            ]);
            $task->source()->associate($reflection);
            $task->save();

            return;
        }

        if ($task->status === TaskStatus::Cancelled) {
            $task->status = TaskStatus::Pending;
            $task->assignee_id = $placement->tutor_id;
            $task->reminder_sent_at = null;
            $task->save();
        }
    }
}
