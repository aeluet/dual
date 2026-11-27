<?php

namespace App\Domain\Imports\Support;

use App\Domain\Imports\Enums\ImportRowAction;

/**
 * Result of evaluating one row against the database for the preview (RF-IMP-02).
 */
final readonly class RowVerdict
{
    /**
     * @param  array<string, mixed>  $payload  stored encrypted in import_rows.payload
     * @param  list<array{level: string, key: string, params: array<string, scalar|null>}>  $issues
     */
    public function __construct(
        public int $rowNo,
        public ImportRowAction $action,
        public array $payload,
        public array $issues = [],
        public ?string $targetType = null,
        public ?int $targetId = null,
    ) {}
}
