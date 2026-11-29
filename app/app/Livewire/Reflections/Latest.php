<?php

namespace App\Livewire\Reflections;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * RF-SEG-03: the student's latest submitted reflection, shown next to the follow-up form.
 * Self-contained so the follow-up view only needs one line:
 *
 *   <livewire:reflections.latest :placement-id="$placementId" />
 *
 * Own tutor only (ReflectionPolicy::viewAny + view). Renders an empty box when the
 * reflections phase is off.
 */
class Latest extends Component
{
    #[Locked]
    public int $placementId;

    public function mount(int $placementId): void
    {
        $this->placementId = $placementId;
        if ($this->enabled()) {
            $this->authorize('viewAny', [StudentReflection::class, $this->placement()]);
        }
    }

    private function enabled(): bool
    {
        return (bool) config('dual.features.reflections');
    }

    private function placement(): Placement
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)->findOrFail($this->placementId);
    }

    public function render(): View
    {
        if (! $this->enabled()) {
            return view('livewire.reflections.latest', ['enabled' => false, 'reflection' => null]);
        }

        $placement = $this->placement();
        $this->authorize('viewAny', [StudentReflection::class, $placement]);

        $reflection = StudentReflection::query()
            ->where('placement_id', $placement->id)
            ->whereNotNull('submitted_at')
            ->orderByDesc('month')
            ->first();
        if ($reflection !== null) {
            $reflection->setRelation('placement', $placement);
            $this->authorize('view', $reflection);
        }

        return view('livewire.reflections.latest', ['enabled' => true, 'reflection' => $reflection]);
    }
}
