<?php

namespace Database\Factories;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Models\Placement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Always created as a draft (model invariant); completed()/closed() walk the real transitions.
 *
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    protected $model = Evaluation::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
        ];
    }

    public function completed(): static
    {
        return $this->afterCreating(function (Evaluation $evaluation): void {
            $evaluation->status = EvaluationStatus::Completed;
            $evaluation->save();
        });
    }

    public function closed(): static
    {
        return $this->completed()->afterCreating(function (Evaluation $evaluation): void {
            $document = Document::factory()->create([
                'placement_id' => $evaluation->placement_id,
                'type' => DocumentType::SignedEvaluation,
            ]);
            $evaluation->signed_document_id = $document->id;
            $evaluation->status = EvaluationStatus::Closed;
            $evaluation->save();
        });
    }
}
