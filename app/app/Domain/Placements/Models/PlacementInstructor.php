<?php

namespace App\Domain\Placements\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\PlacementInstructorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Instructor history of a placement (RF-INS-02). Open row = to_date null.
 *
 * @property int $id
 * @property int $placement_id
 * @property int $instructor_id
 * @property CarbonImmutable $from_date
 * @property CarbonImmutable|null $to_date
 * @property int|null $changed_by
 */
class PlacementInstructor extends Model
{
    /** @use HasFactory<PlacementInstructorFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['placement_id', 'instructor_id', 'from_date', 'to_date', 'changed_by'];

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

    /** @return BelongsTo<Instructor, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
