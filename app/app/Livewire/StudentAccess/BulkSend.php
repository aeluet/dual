<?php

namespace App\Livewire\StudentAccess;

use App\Domain\Identity\Actions\SendBulkStudentAccess;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Tutor screen "Acceso del alumnado" (RF-AUT-05/07): access status of my students and the bulk
 * "send access to all my students with a complete placement and no account", with confirmation
 * showing the number of recipients (UX-04). Route: tutor.student-access.index.
 */
#[Layout('components.layouts.app')]
class BulkSend extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Placement::class);
    }

    public function prepare(SendBulkStudentAccess $bulk): void
    {
        $this->authorize('viewAny', Placement::class);

        if ($bulk->recipients($this->tutor())->count() === 0) {
            $this->dispatch('announce', message: __('invitations.bulk.none'), level: 'info');

            return;
        }

        $this->dispatch('dialog-open', id: 'bulk-access');
    }

    public function send(SendBulkStudentAccess $bulk): void
    {
        $this->authorize('viewAny', Placement::class);

        $result = $bulk($this->tutor());

        $message = (string) __('invitations.bulk.result', ['sent' => $result->sent]);
        if ($result->failed > 0) {
            $message .= ' '.__('invitations.bulk.failed', ['count' => $result->failed]);
        }
        if ($result->limited > 0) {
            $message .= ' '.__('invitations.bulk.limited', ['count' => $result->limited]);
        }

        $this->dispatch('announce', message: $message, level: $result->failed + $result->limited > 0 ? 'error' : 'success');
    }

    public function render(SendBulkStudentAccess $bulk): View
    {
        $this->authorize('viewAny', Placement::class);
        $tutor = $this->tutor();

        $placements = Placement::visibleTo($tutor)
            ->where('placements.tutor_id', $tutor->id)
            ->with(['student', 'cycle'])
            ->join('students', 'students.id', '=', 'placements.student_id')
            ->orderBy('students.last_name_1')->orderBy('students.first_name')
            ->select('placements.*')
            ->get();

        return view('livewire.student-access.bulk-send', [
            'placements' => $placements,
            'recipients' => $bulk->recipients($tutor)->count(),
        ])->title((string) __('invitations.bulk.title'));
    }

    private function tutor(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
