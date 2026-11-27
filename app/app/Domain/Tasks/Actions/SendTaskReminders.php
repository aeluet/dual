<?php

namespace App\Domain\Tasks\Actions;

use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\Notifications\TaskReminderNotification;
use App\Domain\Tasks\Support\TaskLabel;
use App\Models\User;
use App\Support\Formatting\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\App;

/**
 * RF-TAR-06: email to the person responsible for every pending task due in
 * config('dual.reminder_days_before') days (2), exactly once per task (reminder_sent_at).
 *
 * Window = today … today+N, so a task generated or moved inside the window still gets its single
 * reminder the next morning, and a missed run is caught up. Tasks of withdrawn/closed placements
 * and of inactive users are skipped. Run daily at 07:00 by `dual:task-reminders`.
 */
final class SendTaskReminders
{
    /** @return int reminders queued */
    public function __invoke(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $until = $today->addDays((int) config('dual.reminder_days_before', 2));

        $tasks = Task::query()
            ->pending()
            ->whereNull('reminder_sent_at')
            ->whereNotNull('assignee_id')
            ->whereDate('due_on', '>=', $today->toDateString())
            ->whereDate('due_on', '<=', $until->toDateString())
            ->whereHas('placement', fn ($q) => $q->whereNotIn('status', [PlacementStatus::Withdrawn->value, PlacementStatus::Closed->value]))
            ->whereHas('assignee', fn ($q) => $q->where('active', true))
            ->with(['assignee', 'placement.student'])
            ->orderBy('id')
            ->get();

        $sent = 0;
        foreach ($tasks as $task) {
            // Claim atomically: a parallel or repeated run never sends twice.
            $claimed = Task::query()->whereKey($task->id)->whereNull('reminder_sent_at')
                ->update(['reminder_sent_at' => CarbonImmutable::now()]);
            if ($claimed !== 1) {
                continue;
            }

            /** @var User $assignee */
            $assignee = $task->assignee;
            $student = $task->placement->student;

            $assignee->notify($this->build($task, $assignee, $student->first_name.' '.$student->last_name_1));
            $sent++;
        }

        return $sent;
    }

    private function build(Task $task, User $assignee, string $studentName): TaskReminderNotification
    {
        // Labels and the date are rendered in the recipient's language (UX-11/13).
        $previous = App::getLocale();
        App::setLocale($assignee->locale ?: (string) config('app.locale'));

        try {
            return (new TaskReminderNotification(
                $task->id,
                $studentName,
                TaskLabel::of($task),
                Format::date($task->due_on),
                route('tutor.tasks.index'),
            ))->locale($assignee->locale);
        } finally {
            App::setLocale($previous);
        }
    }
}
