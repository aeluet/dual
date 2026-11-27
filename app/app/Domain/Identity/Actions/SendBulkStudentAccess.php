<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Exceptions\StudentAccessNotAllowed;
use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Domain\Identity\Support\BulkAccessResult;
use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * RF-AUT-07 (PUEDE): "Send access to all my students with a complete placement and no account".
 * Recipients = placements tutored by $tutor, complete, with email, without an active account
 * and without a pending link (a pending link is not re-sent). Stops at the 30/hour limit (SEC-07).
 */
final class SendBulkStudentAccess
{
    public function __construct(private readonly SendStudentAccess $send) {}

    /** @return Builder<Placement> */
    public function recipients(User $tutor): Builder
    {
        return Placement::query()
            ->where('placements.tutor_id', $tutor->id)
            ->whereNotNull('placements.completed_at')
            ->where('placements.invitation_status', '!=', InvitationStatus::Active->value)
            ->whereHas('student', fn (Builder $q) => $q->whereNotNull('email')->where('email', '!=', ''))
            ->whereDoesntHave('student.user', fn (Builder $q) => $q->where('active', true))
            ->whereDoesntHave('invitations', fn (Builder $q) => $q->whereNull('used_at')->whereNull('revoked_at')->where('expires_at', '>', now()));
    }

    public function __invoke(User $tutor): BulkAccessResult
    {
        $sent = 0;
        $failed = 0;
        $limited = 0;

        foreach ($this->recipients($tutor)->with('student.user')->orderBy('placements.id')->get() as $placement) {
            if ($limited > 0) {
                $limited++;

                continue;
            }

            try {
                ($this->send)($placement, $tutor);
                $sent++;
            } catch (StudentAccessNotAllowed) {
                $failed++;
            } catch (TooManyInvitations) {
                $limited++;
            }
        }

        return new BulkAccessResult($sent, $failed, $limited);
    }
}
