<?php

namespace App\Domain\FollowUps\Models;

use App\Domain\Planning\Models\PlanOutcome;
use Database\Factories\FollowUpOutcomeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Degree 1-5 of a plan learning outcome in a follow-up (RF-SEG-02). P-3: the degree is per IE (ADR-0018).
 * Written by SaveFollowUpOutcomes, only for the IE of the active plan (RF-PLA-03).
 *
 * @property int $id
 * @property int $follow_up_id
 * @property int $plan_outcome_id
 * @property int $degree
 * @property string|null $comment
 */
class FollowUpOutcome extends Model
{
    /** @use HasFactory<FollowUpOutcomeFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['follow_up_id', 'plan_outcome_id', 'degree', 'comment'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['degree' => 'integer'];
    }

    /** @return BelongsTo<FollowUp, $this> */
    public function followUp(): BelongsTo
    {
        return $this->belongsTo(FollowUp::class);
    }

    /** @return BelongsTo<PlanOutcome, $this> */
    public function planOutcome(): BelongsTo
    {
        return $this->belongsTo(PlanOutcome::class);
    }
}
