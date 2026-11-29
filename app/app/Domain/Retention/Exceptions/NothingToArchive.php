<?php

namespace App\Domain\Retention\Exceptions;

use RuntimeException;

/** RF-INF-03: the cycle has no placements in that academic year. */
final class NothingToArchive extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No placements to archive.');
    }
}
