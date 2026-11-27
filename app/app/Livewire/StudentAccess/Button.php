<?php

namespace App\Livewire\StudentAccess;

use App\Domain\Identity\Actions\ResolveStudentAccess;
use App\Domain\Identity\Actions\SendStudentAccess;
use App\Domain\Identity\Exceptions\StudentAccessNotAllowed;
use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Domain\Identity\Support\StudentAccessEligibility;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use App\Support\Logging\MaskPersonalData;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * "Enviar acceso al alumno" (RF-AUT-02…05, UX-04, C-14). Self-contained, for the placement file (E5):
 *
 *   <livewire:student-access.button :placement="$placement" />
 *
 * Everyone who can view the placement sees the status chip (Sin enviar · Enviado (fecha) ·
 * Caducado · Cuenta activa). Only the placement's tutor gets the button; when it cannot be used
 * the reasons are shown next to it ("Falta email", "Falta tutor"…). Sending asks for confirmation
 * with the masked email. Listens to `student-email-updated` to refresh after E5 edits the email.
 */
class Button extends Component
{
    #[Locked]
    public int $placementId;

    public function mount(Placement $placement): void
    {
        $this->authorize('view', $placement);
        $this->placementId = $placement->id;
    }

    /** Step 1 (UX-04): open the confirmation dialog, or say why it is not possible. */
    public function prepare(StudentAccessEligibility $eligibility): void
    {
        $placement = $this->placement();
        $this->authorize('sendInvitation', $placement);

        $reasons = $eligibility->reasons($placement);
        if ($reasons !== []) {
            $this->announceReasons($reasons);

            return;
        }

        $this->dispatch('dialog-open', id: $this->dialogId());
    }

    /** Step 2: create the inactive account (first time) and send the link. */
    public function send(SendStudentAccess $send): void
    {
        $placement = $this->placement();
        $this->authorize('sendInvitation', $placement);

        /** @var User $tutor */
        $tutor = auth()->user();
        $resend = app(ResolveStudentAccess::class)($placement)->wasSent();

        try {
            $send($placement, $tutor);
        } catch (StudentAccessNotAllowed $e) {
            $this->announceReasons($e->reasons);

            return;
        } catch (TooManyInvitations) {
            $this->dispatch('announce', message: __('invitations.too_many'), level: 'error');

            return;
        }

        $this->dispatch('announce', message: __($resend ? 'invitations.button.resent' : 'invitations.button.sent'), level: 'success');
        $this->dispatch('student-access-sent', placementId: $placement->id);
    }

    #[On('student-email-updated')]
    public function refreshState(): void
    {
        // re-render with the new email/status
    }

    protected function dialogId(): string
    {
        return 'send-access-'.$this->placementId;
    }

    public function render(ResolveStudentAccess $resolve, StudentAccessEligibility $eligibility): View
    {
        $placement = $this->placement();
        $this->authorize('view', $placement);

        $state = $resolve($placement);
        $email = (string) $placement->student->email;

        return view('livewire.student-access.button', [
            'state' => $state,
            'canSend' => auth()->user()?->can('sendInvitation', $placement) ?? false,
            'reasons' => $state->isActive() ? [] : $eligibility->reasons($placement),
            'maskedEmail' => $email !== '' ? MaskPersonalData::email($email) : '',
            'studentName' => $placement->student->first_name,
            'ttlDays' => (int) config('dual.invitation_ttl_days', 7),
        ]);
    }

    private function placement(): Placement
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)->with('student.user')->findOrFail($this->placementId);
    }

    /** @param  list<string>  $reasons */
    private function announceReasons(array $reasons): void
    {
        $text = implode(' · ', array_map(fn (string $key): string => (string) __($key), $reasons));
        $this->dispatch('announce', message: __('invitations.button.not_possible', ['reasons' => $text]), level: 'error');
    }
}
