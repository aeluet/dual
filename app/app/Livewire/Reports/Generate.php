<?php

namespace App\Livewire\Reports;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reports\Jobs\GenerateStudentReport;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * E14 · "Generate the student report" in the placement file (RF-INF-01/02):
 *
 *   <livewire:reports.generate :placement="$placement" />
 *
 * Own tutor and admin (PlacementPolicy::generateReport, C-10). The "include the reflections"
 * box is offered only to who may read them (the own tutor); the admin never gets it, and the job
 * checks it again (ADR-0020). The PDF is generated in the queue and lands in Documents.
 */
class Generate extends Component
{
    #[Locked]
    public int $placementId;

    public bool $include_reflections = false;

    public function mount(Placement $placement): void
    {
        $this->authorize('generateReport', $placement);
        $this->placementId = $placement->id;
    }

    public function generate(): void
    {
        $placement = $this->placement();
        $this->authorize('generateReport', $placement);
        /** @var User $user */
        $user = auth()->user();

        $key = 'student-report:'.$user->id.':'.$placement->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->dispatch('announce', message: __('reports.generate.throttled'), level: 'error');

            return;
        }
        RateLimiter::hit($key, 60);

        $withReflections = $this->include_reflections && GenerateStudentReport::mayIncludeReflections($user, $placement);
        SecurityLog::event('student_report_requested', ['placement_id' => $placement->id, 'include_reflections' => $withReflections]);
        GenerateStudentReport::dispatch($placement->id, $user->id, $withReflections);

        $this->include_reflections = false;
        $this->dispatch('announce', message: __('reports.generate.queued'), level: 'success');
        $this->dispatch('documents-changed', placementId: $placement->id);
    }

    private function placement(): Placement
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)->findOrFail($this->placementId);
    }

    public function render(): View
    {
        $placement = $this->placement();
        $this->authorize('generateReport', $placement);
        /** @var User $user */
        $user = auth()->user();

        return view('livewire.reports.generate', [
            'canIncludeReflections' => (bool) config('dual.features.reflections') && GenerateStudentReport::mayIncludeReflections($user, $placement),
        ]);
    }
}
