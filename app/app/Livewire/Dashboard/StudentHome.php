<?php

namespace App\Livewire\Dashboard;

use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Student start page (RF-DSH-02, UX-10): my data, my company instructor, my tutor's e-mail
 * the reflection of the month (E12, <livewire:reflections.current-month>) and my documents
 * (E8 panel, read only for students). The plan arrives with features.planning (E11).
 * Only the student's own placements.
 */
class StudentHome extends Component
{
    public function mount(): void
    {
        $this->authorizeStudent();
    }

    private function authorizeStudent(): void
    {
        /** @var User $user */
        $user = auth()->user();
        abort_unless($user->isStudent(), 403);
    }

    public function render(): View
    {
        $this->authorizeStudent();
        /** @var User $user */
        $user = auth()->user();

        $placements = Placement::visibleTo($user)
            ->whereIn('placements.student_id', $user->student()->select('id'))
            ->with(['student', 'cycle', 'company', 'academicYear', 'tutor:id,name,email', 'currentInstructorAssignment.instructor'])
            ->orderByDesc('placements.academic_year_id')
            ->get()
            ->each(fn (Placement $p) => $this->authorize('view', $p));

        return view('livewire.dashboard.student-home', ['placements' => $placements]);
    }
}
