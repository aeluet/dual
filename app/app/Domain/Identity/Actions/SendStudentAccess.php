<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Events\StudentAccessSent;
use App\Domain\Identity\Exceptions\StudentAccessNotAllowed;
use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Domain\Identity\Support\IssuedInvitation;
use App\Domain\Identity\Support\StudentAccessEligibility;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Enviar acceso al alumno" (RF-AUT-02…06, A-1, ADR-09). Only the placement's tutor may call it
 * (C-14, PlacementPolicy::sendInvitation — checked by the caller).
 *
 *  1. checks RF-AUT-03 (complete placement + email);
 *  2. creates the student's User on the first send (inactive, no password, role student) and
 *     links students.user_id; keeps the user's email in line with the student's while inactive;
 *  3. reuses InviteUser (revokes the previous link, stores the token hash, 7-day signed URL,
 *     30/hour/tutor limit, security log);
 *  4. refreshes placements.invitation_status and emits StudentAccessSent.
 */
final class SendStudentAccess
{
    public function __construct(
        private readonly StudentAccessEligibility $eligibility,
        private readonly InviteUser $invite,
        private readonly SyncRoles $syncRoles,
        private readonly SyncStudentAccessStatus $syncStatus,
    ) {}

    /**
     * @throws StudentAccessNotAllowed
     * @throws TooManyInvitations
     */
    public function __invoke(Placement $placement, User $tutor): IssuedInvitation
    {
        $placement->loadMissing('student.user');

        $reasons = $this->eligibility->reasons($placement);
        if ($reasons !== []) {
            throw new StudentAccessNotAllowed($reasons);
        }

        /** @var Student $student */
        $student = $placement->student;

        if ($student->user?->active) {
            throw new StudentAccessNotAllowed(['invitations.reasons.already_active']);
        }

        $issued = DB::transaction(function () use ($placement, $student, $tutor): IssuedInvitation {
            $user = $this->studentUser($student);

            return ($this->invite)($user, $tutor, $placement, 'student');
        });

        ($this->syncStatus)($student->refresh());

        StudentAccessSent::dispatch($placement, $issued->invitation);

        return $issued;
    }

    private function studentUser(Student $student): User
    {
        $email = Str::lower(trim((string) $student->email));

        $taken = User::query()
            ->where('email', $email)
            ->when($student->user_id !== null, fn ($q) => $q->whereKeyNot($student->user_id))
            ->exists();
        if ($taken) {
            throw new StudentAccessNotAllowed(['invitations.reasons.email_taken']);
        }

        $user = $student->user;

        if ($user === null) {
            $user = new User([
                'name' => trim($student->first_name.' '.$student->last_name_1.' '.($student->last_name_2 ?? '')),
                'email' => $email,
                'locale' => (string) config('app.locale'),
            ]);
            $user->active = false;
            $user->save();

            ($this->syncRoles)($user, [Role::Student]);

            $student->user_id = $user->id;
            $student->save();
            $student->setRelation('user', $user);
        } elseif ($user->email !== $email) {
            $user->email = $email;
            $user->save();
        }

        return $user;
    }
}
