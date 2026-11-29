<?php

namespace App\Domain\Reflections\Actions;

use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * The tutor adds (or changes) a comment on a submitted reflection (RF-REF-03). Answering is the
 * action of the "talk to the student" task, so its pending ReflectionMeeting task is completed
 * (RF-TAR-04). The audit trail records the month only, never the comment (SEC-21).
 * Authorisation (ReflectionPolicy::comment) is the caller's.
 */
final class CommentReflection
{
    public function __invoke(StudentReflection $reflection, ?string $comment, User $by): StudentReflection
    {
        if (! $reflection->isSubmitted()) {
            throw new DomainException('Only submitted reflections can be commented on.');
        }

        $comment = $comment === null ? null : trim($comment);
        $now = CarbonImmutable::now();

        return DB::transaction(function () use ($reflection, $comment, $by, $now): StudentReflection {
            $reflection->tutor_comment = $comment === '' ? null : $comment;
            $reflection->tutor_commented_at = $now;
            $reflection->tutor_commented_by = $by->id;
            $reflection->save();

            Task::query()
                ->where('placement_id', $reflection->placement_id)
                ->where('type', TaskType::ReflectionMeeting->value)
                ->where('source_type', $reflection->getMorphClass())
                ->where('source_id', $reflection->id)
                ->pending()
                ->get()
                ->each(function (Task $task) use ($now): void {
                    $task->status = TaskStatus::Done;
                    $task->done_at = $now;
                    $task->save();
                });

            activity('placements')
                ->performedOn($reflection->placement()->firstOrFail())
                ->causedBy($by)
                ->withProperties(['reflection_id' => $reflection->id, 'month' => $reflection->month])
                ->event('reflection_commented')
                ->log('reflection_commented');

            return $reflection;
        });
    }
}
