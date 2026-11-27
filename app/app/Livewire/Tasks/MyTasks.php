<?php

namespace App\Livewire\Tasks;

use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Actions\RescheduleTask;
use App\Domain\Tasks\Enums\TaskState;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\TaskStateResolver;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * "Mis tareas" (UX-01, RF-TAR-05): the tutor's pending tasks grouped by urgency
 * (Vencida · ≤ 2 días · Esta semana · Con margen), optionally the done ones, and
 * "move date" for follow-ups (RF-TAR-03). Route: tutor.tasks.index.
 */
#[Layout('components.layouts.app')]
class MyTasks extends Component
{
    #[Url(as: 'done')]
    public bool $showDone = false;

    #[Locked]
    public ?int $editingTaskId = null;

    public string $newDate = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Placement::class);
    }

    public function editDate(int $taskId): void
    {
        $task = $this->task($taskId);
        $this->authorize('manageTutoring', $task->placement);

        $this->editingTaskId = $task->id;
        $this->newDate = $task->due_on->toDateString();
        $this->resetValidation();
        $this->dispatch('dialog-open', id: 'reschedule-task');
    }

    public function reschedule(RescheduleTask $reschedule): void
    {
        if ($this->editingTaskId === null) {
            return;
        }

        $task = $this->task($this->editingTaskId);
        $placement = $task->placement;
        $this->authorize('manageTutoring', $placement);

        $rules = ['required', 'date_format:Y-m-d'];
        if ($placement->starts_on !== null) {
            $rules[] = 'after_or_equal:'.$placement->starts_on->toDateString();
        }
        if ($placement->ends_on !== null) {
            $rules[] = 'before_or_equal:'.$placement->ends_on->toDateString();
        }
        $this->validate(['newDate' => $rules], [], ['newDate' => (string) __('tasks.my.new_date')]);

        /** @var User $user */
        $user = auth()->user();
        $reschedule($task, CarbonImmutable::parse($this->newDate), $user);

        $this->editingTaskId = null;
        $this->dispatch('dialog-close', id: 'reschedule-task');
        $this->dispatch('announce', message: __('tasks.my.rescheduled', ['date' => format_date($task->due_on)]), level: 'success');
    }

    public function render(TaskStateResolver $resolver): View
    {
        $this->authorize('viewAny', Placement::class);
        $today = CarbonImmutable::now();

        $tasks = $this->baseQuery()
            ->when(! $this->showDone, fn (Builder $q) => $q->pending(), fn (Builder $q) => $q->whereIn('status', [TaskStatus::Pending->value, TaskStatus::Done->value]))
            ->with('placement.student')
            ->orderBy('due_on')->orderBy('sequence')->orderBy('id')
            ->get();

        /** @var Collection<string, Collection<int, Task>> $groups */
        $groups = $tasks->groupBy(fn (Task $t): string => $resolver->resolve($t, $today)->value);

        $ordered = collect(TaskState::cases())
            ->filter(fn (TaskState $s): bool => $groups->has($s->value))
            ->mapWithKeys(fn (TaskState $s): array => [$s->value => ['state' => $s, 'tasks' => $groups->get($s->value)]]);

        $editing = $this->editingTaskId !== null ? $tasks->firstWhere('id', $this->editingTaskId) : null;

        return view('livewire.tasks.my-tasks', [
            'groups' => $ordered,
            'editing' => $editing,
            'followUpType' => TaskType::FollowUp,
        ])->title((string) __('tasks.my.title'));
    }

    /** @return Builder<Task> */
    private function baseQuery(): Builder
    {
        /** @var User $user */
        $user = auth()->user();

        return Task::query()->whereIn('placement_id', Placement::visibleTo($user)
            ->where('placements.tutor_id', $user->id)
            ->where('placements.status', '!=', PlacementStatus::Withdrawn->value)
            ->select('placements.id'));
    }

    private function task(int $id): Task
    {
        return $this->baseQuery()->with('placement')->findOrFail($id);
    }
}
