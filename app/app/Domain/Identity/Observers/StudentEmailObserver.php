<?php

namespace App\Domain\Identity\Observers;

use App\Domain\Identity\Actions\RevokeInvitations;
use App\Domain\Identity\Actions\SyncStudentAccessStatus;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Str;

/**
 * RF-AUT-06 / SEC-08: changing the student's email before the account is active invalidates
 * the pending link; the status goes back to "Sin enviar" and the inactive user takes the new
 * email (if free). Active accounts keep their login email (changing it is an admin decision).
 * Registered by App\Providers\WorkflowServiceProvider (the Student model is not edited).
 */
final class StudentEmailObserver
{
    public function __construct(
        private readonly RevokeInvitations $revoke,
        private readonly SyncStudentAccessStatus $sync,
    ) {}

    public function updated(Student $student): void
    {
        if (! $student->wasChanged('email') || $student->user_id === null) {
            return;
        }

        /** @var User|null $user */
        $user = User::query()->find($student->user_id);
        if ($user === null || $user->active) {
            return;
        }

        $revoked = ($this->revoke)($user);

        $email = Str::lower(trim((string) $student->email));
        if ($email !== '' && ! User::query()->where('email', $email)->whereKeyNot($user->id)->exists()) {
            $user->email = $email;
            $user->save();
        }

        if ($revoked > 0) {
            SecurityLog::event('invitation_revoked', ['user_id' => $user->id, 'student_id' => $student->id, 'reason' => 'email_changed']);
        }

        ($this->sync)($student);
    }
}
