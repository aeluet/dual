<?php

namespace App\Domain\Documents\Support;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;

/**
 * Mandatory documents checklist (RF-DOC-05). The list is pending a decision of the centre:
 * config('dual.documents.required') overrides the default below (contract/grant, student
 * commitment and calendar). The "documents" task closes when nothing is missing.
 */
final class RequiredDocuments
{
    private const DEFAULT = ['contract', 'student_commitment', 'calendar'];

    /** @return list<DocumentType> */
    public function types(): array
    {
        /** @var list<string> $configured */
        $configured = (array) config('dual.documents.required', self::DEFAULT);

        return array_values(array_map(fn (string $type): DocumentType => DocumentType::from($type), $configured));
    }

    /**
     * Required types with no uploaded document yet, in checklist order.
     *
     * @param  list<string>|null  $uploadedTypes  already loaded types (avoids a query)
     * @return list<DocumentType>
     */
    public function missing(Placement $placement, ?array $uploadedTypes = null): array
    {
        $uploadedTypes ??= Document::query()
            ->where('placement_id', $placement->id)
            ->distinct()
            ->pluck('type')
            ->map(fn (mixed $type): string => $type instanceof DocumentType ? $type->value : (string) $type)
            ->all();

        return array_values(array_filter(
            $this->types(),
            fn (DocumentType $type): bool => ! in_array($type->value, $uploadedTypes, true),
        ));
    }
}
