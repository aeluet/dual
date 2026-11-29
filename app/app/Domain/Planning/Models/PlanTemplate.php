<?php

namespace App\Domain\Planning\Models;

use App\Domain\Catalog\Models\Cycle;
use App\Models\User;
use Database\Factories\PlanTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tutor's saved selection (modules + IE + activities) for one cycle (RF-PLA-06).
 * payload = PlanPayload shape (catalogue ids + activity descriptions). Planned months are not
 * stored in templates: every placement has its own periods.
 *
 * @property int $id
 * @property int $owner_id
 * @property int $cycle_id
 * @property string $name
 * @property array<int, mixed> $payload
 */
class PlanTemplate extends Model
{
    /** @use HasFactory<PlanTemplateFactory> */
    use HasFactory;

    /** owner_id is set by SavePlanTemplate, never mass assigned. @var list<string> */
    protected $fillable = ['cycle_id', 'name', 'payload'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<Cycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }
}
