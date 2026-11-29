<?php

namespace App\Domain\Planning\Models;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use Database\Factories\PlanOutcomeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An IE chosen for the plan (RF-PLA-01, step 2). Number and text are snapshots (RF-CAT-05),
 * Basque only (UX-12). The follow-ups grade it 1–5 (P-3: the degree is per IE, ADR-0018).
 *
 * @property int $id
 * @property int $plan_module_id
 * @property int|null $learning_outcome_id
 * @property int $number_snapshot
 * @property string $text_snapshot
 * @property int $position
 */
class PlanOutcome extends Model
{
    /** @use HasFactory<PlanOutcomeFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['plan_module_id', 'learning_outcome_id', 'number_snapshot', 'text_snapshot', 'position'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['number_snapshot' => 'integer', 'position' => 'integer'];
    }

    /** @return BelongsTo<PlanModule, $this> */
    public function planModule(): BelongsTo
    {
        return $this->belongsTo(PlanModule::class);
    }

    /** @return BelongsTo<LearningOutcome, $this> */
    public function learningOutcome(): BelongsTo
    {
        return $this->belongsTo(LearningOutcome::class);
    }

    /** @return HasMany<PlanActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(PlanActivity::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<FollowUpOutcome, $this> */
    public function degrees(): HasMany
    {
        return $this->hasMany(FollowUpOutcome::class);
    }
}
