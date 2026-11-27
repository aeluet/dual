<?php

namespace App\Domain\Tasks\Models;

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Tutor task (RF-TAR-*). Admins have computed lists, not tasks (A-5).
 * due_on_overridden = moved by hand; never recalculated (A-6).
 *
 * @property int $id
 * @property int $placement_id
 * @property TaskType $type
 * @property int|null $sequence
 * @property CarbonImmutable $due_on
 * @property bool $due_on_overridden
 * @property int|null $assignee_id
 * @property TaskStatus $status
 * @property CarbonImmutable|null $done_at
 * @property CarbonImmutable|null $reminder_sent_at
 * @property string|null $source_type
 * @property int|null $source_id
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['placement_id', 'type', 'sequence', 'due_on', 'due_on_overridden', 'assignee_id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'status' => TaskStatus::class,
            'sequence' => 'integer',
            'due_on' => 'immutable_date',
            'due_on_overridden' => 'boolean',
            'done_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TaskStatus::Pending->value);
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return MorphTo<Model, $this> The record whose action completed the task (RF-TAR-04). */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasOne<FollowUp, $this> */
    public function followUp(): HasOne
    {
        return $this->hasOne(FollowUp::class);
    }
}
