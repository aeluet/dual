<?php

namespace App\Domain\Imports\Support;

/**
 * One meaningful row produced by a parser (never written to the DB by the parser itself).
 */
final readonly class ParsedRow
{
    /**
     * @param  array<string, mixed>  $data  normalised values
     * @param  list<array{level: string, key: string, params: array<string, scalar|null>}>  $issues
     */
    public function __construct(
        public int $rowNo,
        public array $data,
        public array $issues = [],
    ) {}

    public function hasErrors(): bool
    {
        return Issue::hasErrors($this->issues);
    }
}
