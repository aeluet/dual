<?php

namespace App\Livewire\Reflections;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * "Mis reflexiones" (E12): the student's own placements, each with its months (Panel).
 * Route student.reflections.index (role:student). Only the student's own placements.
 */
#[Layout('components.layouts.app')]
class StudentIndex extends Component
{
    public function mount(): void
    {
        abort_unless((bool) config('dual.features.reflections'), 404);
        abort_unless($this->user()->isStudent(), 403);
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function render(): View
    {
        $user = $this->user();
        abort_unless($user->isStudent(), 403);

        $placements = Placement::visibleTo($user)
            ->whereIn('placements.student_id', $user->student()->select('id'))
            ->with(['academicYear', 'company'])
            ->orderByDesc('placements.academic_year_id')
            ->get()
            ->each(fn (Placement $p) => $this->authorize('viewAny', [StudentReflection::class, $p]));

        return view('livewire.reflections.student-index', ['placements' => $placements])
            ->title((string) __('reflections.index.title'));
    }
}
