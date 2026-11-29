<?php

namespace App\Domain\Placements\Exceptions;

use LogicException;

/** RF-RET-04 / C-7: companies are never deleted (natural-person ones are pseudonymised instead). */
final class CompanyDeletionForbidden extends LogicException
{
    public function __construct()
    {
        parent::__construct('Companies are never deleted (RF-RET-04).');
    }
}
