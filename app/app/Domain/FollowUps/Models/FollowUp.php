<?php

namespace App\Domain\FollowUps\Models;

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Enums\FollowUpType;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Database\Factories\FollowUpFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Follow-up (jarraipena) 1/3, 2/3, 3/3 (RF-SEG-*). The due date is the linked task's (A-10).
 *
 * @property int $id
 * @property int $placement_id
 * @property int|null $task_id
 * @property int $sequence
 * @property CarbonImmutable|null $held_on
 * @property FollowUpType|null $type
 * @property list<string>|null $attendees
 * @property string|null $observations
 * @property string|null $incidents
 * @property string|null $agreements
 * @property bool $has_incident
 * @property int|null $instructor_id
 * @property FollowUpStatus $status
 * @property CarbonImmutable|null $closed_at
 * @property array<string, mixed>|null $extra
 */
class FollowUp extends Model
{
    /** @use HasFactory<FollowUpFactory> */
    use HasFactory;

    use LogsActivity;

    public const COUNT = 3;

    /** @var list<string> */
    protected $fillable = [
        'placement_id', 'task_id', 'sequence', 'held_on', 'type', 'attendees',
        'observations', 'incidents', 'agreements', 'has_incident', 'instructor_id', 'extra',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'open'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'held_on' => 'immutable_date',
            'type' => FollowUpType::class,
            'attendees' => 'array',
            'has_incident' => 'boolean',
            'status' => FollowUpStatus::class,
            'closed_at' => 'immutable_datetime',
            'extra' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Free-text fields are not copied into the audit log (minimisation).
        return LogOptions::defaults()->logOnly(['held_on', 'type', 'has_incident', 'status', 'instructor_id'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('placements');
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<Instructor, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /** @return HasMany<FollowUpOutcome, $this> */
    public function outcomes(): HasMany
    {
        return $this->hasMany(FollowUpOutcome::class);
    }
}
