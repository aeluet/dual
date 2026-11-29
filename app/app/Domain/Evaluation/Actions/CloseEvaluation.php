<?php

namespace App\Domain\Evaluation\Actions;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Events\TaskActionCompleted;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * completed → closed (RF-EVA-06): the ficha signed by instructor and tutor has been uploaded as a
 * "signed evaluation" document of the same placement (StoreDocument, by the caller) and is linked
 * in signed_document_id. From then on the evaluation and its grades are read only, the signed
 * document cannot be deleted (DocumentPolicy) and the placement is `cerrado` (§8.3).
 * Idempotent on a closed evaluation. Authorisation (EvaluationPolicy::close) is the caller's job.
 */
final class CloseEvaluation
{
    public function __invoke(Evaluation $evaluation, Document $signed, User $by): Evaluation
    {
        if ($evaluation->isClosed()) {
            return $evaluation;
        }
        if ($signed->placement_id !== $evaluation->placement_id || $signed->type !== DocumentType::SignedEvaluation) {
            throw new InvalidArgumentException('The signed ficha must be a signed_evaluation document of the same placement.');
        }

        return DB::transaction(function () use ($evaluation, $signed, $by): Evaluation {
            $evaluation->signed_document_id = $signed->id;
            $evaluation->status = EvaluationStatus::Closed; // the model guard requires completed + the document
            $evaluation->save();

            activity('placements')
                ->performedOn($evaluation)
                ->causedBy($by)
                ->withProperties(['placement_id' => $evaluation->placement_id, 'document_id' => $signed->id])
                ->event('evaluation_closed')
                ->log('evaluation_closed');

            $placement = $evaluation->placement()->firstOrFail();
            $placement->save(); // → cerrado (ComputeStatus)

            TaskActionCompleted::dispatch($placement, TaskType::Evaluation, null, $evaluation);

            return $evaluation;
        });
    }
}
