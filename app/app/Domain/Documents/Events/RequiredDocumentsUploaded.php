<?php

namespace App\Domain\Documents\Events;

use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Every mandatory document of the checklist is now uploaded (RF-DOC-05).
 * Emitted by Documents\Actions\StoreDocument. Closes the "documents" task (RF-TAR-04).
 */
final class RequiredDocumentsUploaded implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Placement $placement,
        public readonly Document $lastDocument,
    ) {}
}
