<?php

namespace App\Domain\Imports\Support;

/**
 * Output of a parser: rows plus file-level facts (meta) for the preview summary.
 */
final readonly class ParseResult
{
    /**
     * @param  list<ParsedRow>  $rows
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public array $rows,
        public array $meta = [],
    ) {}

    public function count(): int
    {
        return count($this->rows);
    }
}
