<?php

namespace App\Domain\Evaluation\Support;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Exceptions\EvaluationIsClosed;
use App\Domain\Evaluation\Models\Evaluation;
use Illuminate\Database\Eloquent\Model;

/**
 * RF-EVA-06 for the grade rows: nothing is written or deleted once their evaluation is closed.
 *
 * @mixin Model
 */
trait FrozenWhenEvaluationClosed
{
    protected static function bootFrozenWhenEvaluationClosed(): void
    {
        $guard = function (Model $grade): void {
            $evaluationId = (int) $grade->getAttribute('evaluation_id');
            $status = Evaluation::query()->whereKey($evaluationId)->value('status');

            if ($status === EvaluationStatus::Closed->value || $status === EvaluationStatus::Closed) {
                throw EvaluationIsClosed::make($evaluationId);
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }
}
