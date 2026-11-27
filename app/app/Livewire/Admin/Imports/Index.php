<?php

namespace App\Livewire\Admin\Imports;

use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Import history and entry points (RF-IMP-08). Admin only.
 */
#[Layout('components.layouts.app')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', ImportRun::class);
    }

    public function render(): View
    {
        $this->authorize('viewAny', ImportRun::class);

        return view('livewire.admin.imports.index', [
            'kinds' => [ImportKind::Placements, ImportKind::Calendar],
        ])->title((string) __('imports.history.title'));
    }
}
