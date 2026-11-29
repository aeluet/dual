<?php

namespace App\Domain\Planning\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PlanActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Activity (eginkizuna) of a plan IE with an optional planned month range (RF-PLA-02).
 * planned_from / planned_to are stored as the first day of their month. Reordered with
 * up/down buttons (position), never drag and drop (SC 2.5.7).
 *
 * @property int $id
 * @property int $plan_outcome_id
 * @property string $description
 * @property CarbonImmutable|null $planned_from
 * @property CarbonImmutable|null $planned_to
 * @property int $position
 */
class PlanActivity extends Model
{
    /** @use HasFactory<PlanActivityFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['plan_outcome_id', 'description', 'planned_from', 'planned_to', 'position'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'planned_from' => 'immutable_date',
            'planned_to' => 'immutable_date',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<PlanOutcome, $this> */
    public function planOutcome(): BelongsTo
    {
        return $this->belongsTo(PlanOutcome::class);
    }
}
