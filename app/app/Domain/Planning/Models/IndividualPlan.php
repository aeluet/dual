<?php

namespace App\Domain\Planning\Models;

use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Enums\PlanStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\IndividualPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Individual plan (banakako plana) of a placement, one per placement (RF-PLA-01…08).
 * Only its modules/IE appear in follow-ups, matrix and evaluation (RF-PLA-03).
 * status and activated_at change only through ActivatePlan.
 *
 * @property int $id
 * @property int $placement_id
 * @property PlanStatus $status
 * @property int|null $created_by
 * @property CarbonImmutable|null $activated_at
 */
class IndividualPlan extends Model
{
    /** @use HasFactory<IndividualPlanFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['placement_id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PlanStatus::class,
            'activated_at' => 'immutable_datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === PlanStatus::Active;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('placements');
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<PlanModule, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(PlanModule::class, 'plan_id')->orderBy('position')->orderBy('module_number_snapshot');
    }

    /** @return HasManyThrough<PlanOutcome, PlanModule, $this> */
    public function outcomes(): HasManyThrough
    {
        return $this->hasManyThrough(PlanOutcome::class, PlanModule::class, 'plan_id', 'plan_module_id');
    }
}
