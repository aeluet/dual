<?php

namespace App\Livewire\Tasks;

use App\Domain\Placements\Actions\IsComplete;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin lists (RF-TAR-08, A-5): admins have no tasks, they have computed lists:
 *  - incomplete placements (with what is missing, e.g. "Falta tutor");
 *  - tasks overdue by more than 7 days, grouped by tutor.
 * Task names and dates only: no tutoring content (C-10). Route: admin.tasks.index.
 */
#[Layout('components.layouts.app')]
class AdminOverview extends Component
{
    public const OVERDUE_DAYS = 7;

    public const LIMIT = 200;

    public function mount(): void
    {
        $this->authorize('viewAdminDashboard');
    }

    public function render(IsComplete $isComplete): View
    {
        $this->authorize('viewAdminDashboard');

        /** @var User $admin */
        $admin = auth()->user();
        $active = Placement::visibleTo($admin)->where('placements.status', '!=', PlacementStatus::Withdrawn->value);

        $incomplete = (clone $active)
            ->whereNull('placements.completed_at')
            ->with(['student', 'cycle'])
            ->orderBy('placements.id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Placement $p): array => ['placement' => $p, 'missing' => $isComplete->missing($p)]);

        $overdue = Task::query()
            ->pending()
            ->whereDate('due_on', '<', CarbonImmutable::today()->subDays(self::OVERDUE_DAYS)->toDateString())
            ->whereIn('placement_id', (clone $active)->select('placements.id'))
            ->with(['placement.student', 'placement.tutor'])
            ->orderBy('due_on')
            ->limit(self::LIMIT)
            ->get()
            ->groupBy(fn (Task $t): int => (int) $t->placement->tutor_id)
            ->sortBy(fn ($tasks): string => (string) $tasks->first()?->placement->tutor?->name);

        return view('livewire.tasks.admin-overview', [
            'incomplete' => $incomplete,
            'overdue' => $overdue,
            'overdueDays' => self::OVERDUE_DAYS,
            'today' => CarbonImmutable::today(),
        ])->title((string) __('tasks.admin.title'));
    }
}
