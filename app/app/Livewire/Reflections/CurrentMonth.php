<?php

namespace App\Livewire\Reflections;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Domain\Tasks\TaskStateResolver;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Reflexión del mes" on the student's start page (RF-DSH-02, UX-01): the state of this month's
 * reflection (sent / draft / to do) plus, while it is due, the deadline state of RF-TAR-05
 * (Vencida · ≤ 2 días · Esta semana · Con margen) with the last day of the month as due date.
 *
 *   <livewire:reflections.current-month :placement="$placement" />
 */
class CurrentMonth extends Component
{
    #[Locked]
    public int $placementId;

    public function mount(Placement $placement): void
    {
        $this->placementId = $placement->id;
        if ($this->enabled()) {
            $this->authorize('viewAny', [StudentReflection::class, $placement]);
        }
    }

    private function enabled(): bool
    {
        return (bool) config('dual.features.reflections');
    }

    public function render(TaskStateResolver $states): View
    {
        if (! $this->enabled()) {
            return view('livewire.reflections.current-month', ['enabled' => false]);
        }

        /** @var User $user */
        $user = auth()->user();
        $placement = Placement::visibleTo($user)->findOrFail($this->placementId);
        $this->authorize('viewAny', [StudentReflection::class, $placement]);

        $month = ReflectionMonths::current($placement);
        $reflection = $month === null ? null : StudentReflection::query()
            ->where('placement_id', $placement->id)
            ->where('month', $month)
            ->first();
        $state = $month === null ? null : ReflectionMonths::state($month, $reflection);
        $deadline = $month === null ? null : ReflectionMonths::deadline($month);

        return view('livewire.reflections.current-month', [
            'enabled' => true,
            'month' => $month,
            'monthLabel' => $month !== null ? ReflectionMonths::label($month) : null,
            'reflection' => $reflection,
            'state' => $state,
            'deadline' => $deadline,
            'deadlineState' => $deadline !== null && ! ($reflection?->isSubmitted() ?? false)
                ? $states->forDate($deadline, false, CarbonImmutable::now())
                : null,
            'editable' => $month !== null && ReflectionMonths::isEditable($placement, $month),
        ]);
    }
}
