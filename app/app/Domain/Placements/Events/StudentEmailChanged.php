<?php

namespace App\Domain\Placements\Events;

use App\Domain\Placements\Models\Student;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * The student's email was edited on the placement file. E7 listens to revoke a pending
 * invitation (RF-AUT-06: changing the email before activation revokes the link).
 * Carries no email addresses (SEC-21): read them from the model if needed.
 */
final class StudentEmailChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Student $student) {}
}
