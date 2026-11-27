<?php

namespace App\Domain\Placements\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\PlacementTutorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Tutor history (RF-TUT-04). The current tutor is denormalised on placements.tutor_id (ADR-08);
 * keep both in sync through the AssignTutor action (E6).
 *
 * @property int $id
 * @property int $placement_id
 * @property int $user_id
 * @property CarbonImmutable $from_date
 * @property CarbonImmutable|null $to_date
 * @property int|null $assigned_by
 */
class PlacementTutor extends Model
{
    /** @use HasFactory<PlacementTutorFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['placement_id', 'user_id', 'from_date', 'to_date', 'assigned_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['from_date' => 'immutable_date', 'to_date' => 'immutable_date'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('placements');
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
