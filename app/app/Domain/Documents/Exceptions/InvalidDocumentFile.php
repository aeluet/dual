<?php

namespace App\Domain\Documents\Exceptions;

use RuntimeException;

/** Rejected upload. $reason: extension | size | content. Message: __('documents.errors.<reason>'). */
final class InvalidDocumentFile extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct("Invalid document file: {$reason}");
    }

    public function messageKey(): string
    {
        return 'documents.errors.'.$this->reason;
    }
}
