<?php

namespace Database\Factories;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'type' => DocumentType::Contract,
            'disk' => 'documents',
            'path' => Str::uuid()->toString().'.pdf',
            'original_name' => 'kontratua.pdf',
            'mime' => 'application/pdf',
            'size' => 12345,
            'version' => 1,
        ];
    }
}
