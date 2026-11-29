<?php

namespace App\Domain\Planning\Models;

use App\Domain\Catalog\Models\Module;
use Database\Factories\PlanModuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A catalogue module chosen for the plan (RF-PLA-01, step 1). Number and name are snapshots
 * (RF-CAT-05): always render them, never the live catalogue row. Basque only (UX-12).
 *
 * @property int $id
 * @property int $plan_id
 * @property int|null $module_id
 * @property int $module_number_snapshot
 * @property string $module_name_snapshot
 * @property int $position
 */
class PlanModule extends Model
{
    /** @use HasFactory<PlanModuleFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['plan_id', 'module_id', 'module_number_snapshot', 'module_name_snapshot', 'position'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['module_number_snapshot' => 'integer', 'position' => 'integer'];
    }

    /** @return BelongsTo<IndividualPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(IndividualPlan::class, 'plan_id');
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return HasMany<PlanOutcome, $this> */
    public function outcomes(): HasMany
    {
        return $this->hasMany(PlanOutcome::class)->orderBy('position')->orderBy('number_snapshot');
    }
}
