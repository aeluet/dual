<?php

namespace App\Domain\Evaluation\Models;

use App\Domain\Evaluation\Casts\GradeCast;
use App\Domain\Evaluation\Support\FrozenWhenEvaluationClosed;
use App\Domain\Shared\ValueObjects\Grade;
use Database\Factories\EvaluationCompetencyGradeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Grade 0–10 of one personal and social competency (RF-EVA-03). The same grade applies to
 * every module of the plan (ficha, sheet 3, note (1)).
 *
 * @property int $id
 * @property int $evaluation_id
 * @property int $evaluation_competency_id
 * @property Grade|null $grade
 */
class EvaluationCompetencyGrade extends Model
{
    /** @use HasFactory<EvaluationCompetencyGradeFactory> */
    use FrozenWhenEvaluationClosed, HasFactory;

    /** @var list<string> */
    protected $fillable = ['evaluation_id', 'evaluation_competency_id', 'grade'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['grade' => GradeCast::class];
    }

    /** @return BelongsTo<Evaluation, $this> */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /** @return BelongsTo<EvaluationCompetency, $this> */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(EvaluationCompetency::class, 'evaluation_competency_id');
    }
}
