<?php

namespace App\Domain\Imports\Exceptions;

use RuntimeException;

/**
 * The uploaded file cannot be imported at all (wrong type, missing sheet/header, too many rows...).
 * `reason` is a key of the `imports.rejected` translation group; never carries personal data.
 */
final class ImportFileRejected extends RuntimeException
{
    /**
     * @param  array<string, scalar>  $params
     */
    public function __construct(public readonly string $reason, public readonly array $params = [])
    {
        parent::__construct('Import file rejected: '.$reason);
    }

    public function translationKey(): string
    {
        return 'imports.rejected.'.$this->reason;
    }
}
