<?php

namespace App\Domain\Tasks;

use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\Support\NextTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * "Próxima tarea" of a placement = its pending task with the earliest due date
 * (ties: follow-up sequence, then id). Three ways to use it, none with N+1:
 *
 *  1. Lists (E5 DataTable) — one SQL query, sortable:
 *       $query = app(NextTaskResolver::class)->addToQuery(Placement::visibleTo($user)->with(...));
 *       Column::make('next_task', __('tasks.next.column'))->sortable('next_task_due_on')
 *           ->view('tasks.partials.next-task', fn (Placement $p) => ['next' => NextTaskResolver::fromAttributes($p)])
 *  2. A loaded collection — one extra query:  $resolver->preload($placements); $p->getRelation('nextTask')
 *  3. A single placement (the file):          $resolver->forPlacement($placement)
 */
final class NextTaskResolver
{
    private const COLUMNS = ['id', 'type', 'sequence', 'due_on'];

    public function forPlacement(Placement $placement): ?Task
    {
        return $this->pendingQuery()->where('placement_id', $placement->id)->first();
    }

    /**
     * @param  iterable<Placement>  $placements
     * @return array<int, Task> placement id => next task (placements without pending tasks are absent)
     */
    public function forPlacements(iterable $placements): array
    {
        $ids = [];
        foreach ($placements as $placement) {
            $ids[] = $placement->id;
        }
        if ($ids === []) {
            return [];
        }

        $next = [];
        foreach ($this->pendingQuery()->whereIn('placement_id', array_unique($ids))->get() as $task) {
            $next[$task->placement_id] ??= $task;
        }

        return $next;
    }

    /**
     * Sets the "nextTask" relation (Task|null) on every placement with a single query.
     *
     * @param  Collection<int, Placement>  $placements
     * @return Collection<int, Placement>
     */
    public function preload(Collection $placements): Collection
    {
        $next = $this->forPlacements($placements);

        return $placements->each(fn (Placement $p) => $p->setRelation('nextTask', $next[$p->id] ?? null));
    }

    /**
     * Adds next_task_id, next_task_type, next_task_sequence and next_task_due_on (correlated sub-selects).
     *
     * @param  Builder<Placement>  $query
     * @return Builder<Placement>
     */
    public function addToQuery(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('placements.*');
        }

        foreach (self::COLUMNS as $column) {
            $query->addSelect(['next_task_'.$column => Task::query()
                ->select($column)
                ->whereColumn('tasks.placement_id', 'placements.id')
                ->where('tasks.status', TaskStatus::Pending->value)
                ->orderBy('due_on')->orderBy('sequence')->orderBy('id')
                ->limit(1),
            ]);
        }

        return $query;
    }

    /** Reads the columns added by addToQuery(). */
    public static function fromAttributes(Placement $placement): ?NextTask
    {
        $id = $placement->getAttribute('next_task_id');
        if ($id === null) {
            return null;
        }

        $sequence = $placement->getAttribute('next_task_sequence');

        return new NextTask(
            (int) $id,
            TaskType::from((string) $placement->getAttribute('next_task_type')),
            $sequence !== null ? (int) $sequence : null,
            CarbonImmutable::parse((string) $placement->getAttribute('next_task_due_on'))->startOfDay(),
        );
    }

    /** @return Builder<Task> */
    private function pendingQuery(): Builder
    {
        return Task::query()->pending()->orderBy('due_on')->orderBy('sequence')->orderBy('id');
    }
}
