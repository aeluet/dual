<?php

namespace App\Livewire\Dashboard;

use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskState;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\NextTaskResolver;
use App\Domain\Tasks\TaskStateResolver;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * Tutor start page (RF-DSH-01, UX-01 "what do I have to do now?", UX-10):
 * counters (overdue / this week), the next tasks checklist, my students with their next task
 * (NextTaskResolver), students without access sent and without instructor.
 * Only the tutor's own, non-withdrawn placements (visibleTo + tutor_id).
 */
class TutorHome extends Component
{
    public const CHECKLIST = 8;

    public const STUDENTS = 10;

    public function mount(): void
    {
        $this->authorizeTutor();
    }

    private function authorizeTutor(): void
    {
        $this->authorize('viewAny', Placement::class);
        /** @var User $user */
        $user = auth()->user();
        abort_unless($user->isTutor(), 403);
    }

    /** @return Builder<Placement> */
    private function mine(): Builder
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)
            ->where('placements.tutor_id', $user->id)
            ->where('placements.status', '!=', PlacementStatus::Withdrawn->value);
    }

    public function render(NextTaskResolver $next, TaskStateResolver $states): View
    {
        $this->authorizeTutor();
        $today = CarbonImmutable::now();

        $total = (clone $this->mine())->count();

        $pending = Task::query()->pending()
            ->whereIn('placement_id', (clone $this->mine())->select('placements.id'))
            ->with('placement.student')
            ->orderBy('due_on')->orderBy('sequence')->orderBy('id')
            ->get();

        $counts = ['overdue' => 0, 'this_week' => 0];
        foreach ($pending as $task) {
            $state = $states->resolve($task, $today);
            if ($state === TaskState::Overdue) {
                $counts['overdue']++;
            } elseif ($state === TaskState::DueSoon || $state === TaskState::ThisWeek) {
                $counts['this_week']++;
            }
        }

        $students = $next->addToQuery((clone $this->mine())->with(['student', 'cycle', 'company']))
            ->orderByRaw('next_task_due_on is null')
            ->orderBy('next_task_due_on')
            ->limit(self::STUDENTS)
            ->get();

        $withoutAccess = (clone $this->mine())
            ->where('placements.invitation_status', InvitationStatus::None->value)
            ->with('student')->orderBy('placements.id')->get();

        $withoutInstructor = (clone $this->mine())
            ->whereDoesntHave('instructorAssignments', fn (Builder $q) => $q->whereNull('to_date'))
            ->with('student')->orderBy('placements.id')->get();

        return view('livewire.dashboard.tutor-home', [
            'total' => $total,
            'counts' => $counts,
            'pendingCount' => $pending->count(),
            'checklist' => $pending->take(self::CHECKLIST)
                ->map(fn (Task $task): array => ['task' => $task, 'state' => $states->resolve($task, $today)]),
            'students' => $students,
            'withoutAccess' => $withoutAccess,
            'withoutInstructor' => $withoutInstructor,
        ]);
    }
}
