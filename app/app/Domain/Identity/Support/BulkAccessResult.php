<?php

namespace App\Domain\Identity\Support;

/** Outcome of SendBulkStudentAccess. */
final readonly class BulkAccessResult
{
    public function __construct(
        public int $sent,
        public int $failed,
        public int $limited,
    ) {}
}
