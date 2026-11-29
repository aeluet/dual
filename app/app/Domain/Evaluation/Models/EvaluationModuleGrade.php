<?php

namespace App\Domain\Evaluation\Models;

use App\Domain\Catalog\Models\Module;
use App\Domain\Evaluation\Casts\ContributionCast;
use App\Domain\Evaluation\Casts\GradeCast;
use App\Domain\Evaluation\Support\Contribution;
use App\Domain\Evaluation\Support\FrozenWhenEvaluationClosed;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Shared\ValueObjects\Grade;
use Database\Factories\EvaluationModuleGradeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Grade of one plan module (RF-EVA-02) and its computed company grade / contribution (§8.4).
 * company_grade and module_contribution are written from GradeCalculator::module(), never typed.
 * The module number and name are snapshots (spec §5.2): the ficha does not change when the
 * catalogue does. plan_module_id → plan_modules (E11); the relation is added by E13 after merging E11.
 *
 * @property int $id
 * @property int $evaluation_id
 * @property int $plan_module_id
 * @property int|null $module_id
 * @property int|null $module_number_snapshot
 * @property string $module_name_snapshot
 * @property int $position
 * @property Grade|null $outcome_grade
 * @property Grade|null $company_grade
 * @property Contribution|null $module_contribution
 */
class EvaluationModuleGrade extends Model
{
    /** @use HasFactory<EvaluationModuleGradeFactory> */
    use FrozenWhenEvaluationClosed, HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'evaluation_id', 'plan_module_id', 'module_id', 'module_number_snapshot', 'module_name_snapshot',
        'position', 'outcome_grade', 'company_grade', 'module_contribution',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'module_number_snapshot' => 'integer',
            'position' => 'integer',
            'outcome_grade' => GradeCast::class,
            'company_grade' => GradeCast::class,
            'module_contribution' => ContributionCast::class,
        ];
    }

    /** @return BelongsTo<Evaluation, $this> */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /** @return BelongsTo<PlanModule, $this> The plan module graded (E11; RF-EVA-02: modules of the plan). */
    public function planModule(): BelongsTo
    {
        return $this->belongsTo(PlanModule::class);
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
