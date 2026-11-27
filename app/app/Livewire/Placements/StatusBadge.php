<?php

namespace App\Livewire\Placements;

use App\Domain\Placements\Actions\IsComplete;
use App\Domain\Placements\Models\Placement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Status chip + "ficha incompleta" reasons in the file header; refreshed after edits. */
class StatusBadge extends Component
{
    #[Locked]
    public Placement $placement;

    #[On('placement-updated')]
    public function refreshPlacement(): void
    {
        $this->placement->refresh();
    }

    public function render(IsComplete $isComplete): View
    {
        $this->authorize('view', $this->placement);

        return view('livewire.placements.status-badge', [
            'missing' => auth()->user()?->can('update', $this->placement) ? $isComplete->missing($this->placement) : [],
        ]);
    }
}
