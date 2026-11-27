<?php

namespace App\Domain\Tasks\Listeners;

use App\Domain\Documents\Events\RequiredDocumentsUploaded;
use App\Domain\FollowUps\Events\FollowUpClosed;
use App\Domain\FollowUps\Events\FollowUpReopened;
use App\Domain\Identity\Events\StudentAccessSent;
use App\Domain\Placements\Events\InstructorAssigned;
use App\Domain\Tasks\Actions\CompleteTask;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Events\TaskActionCompleted;

/**
 * RF-TAR-04: tasks are closed by the action they ask for, never by hand.
 * Each handle* method is auto-discovered by its type-hinted event. All idempotent.
 */
final class CloseTasksOnDomainEvents
{
    public function __construct(private readonly CompleteTask $complete) {}

    public function handleInstructorAssigned(InstructorAssigned $event): void
    {
        ($this->complete)($event->assignment->placement_id, TaskType::Instructor, null, $event->assignment);
    }

    public function handleRequiredDocumentsUploaded(RequiredDocumentsUploaded $event): void
    {
        ($this->complete)($event->placement, TaskType::Documents, null, $event->lastDocument);
    }

    public function handleFollowUpClosed(FollowUpClosed $event): void
    {
        ($this->complete)($event->followUp->placement_id, TaskType::FollowUp, $event->followUp->sequence, $event->followUp);
    }

    public function handleFollowUpReopened(FollowUpReopened $event): void
    {
        $this->complete->reopen($event->followUp->placement_id, TaskType::FollowUp, $event->followUp->sequence);
    }

    public function handleStudentAccessSent(StudentAccessSent $event): void
    {
        ($this->complete)($event->placement, TaskType::SendAccess, null, $event->invitation);
    }

    public function handleTaskActionCompleted(TaskActionCompleted $event): void
    {
        ($this->complete)($event->placement, $event->type, $event->sequence, $event->source);
    }
}
