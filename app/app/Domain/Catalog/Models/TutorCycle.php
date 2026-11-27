<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\TutorCycleOrigin;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Cycles of a tutor (RF-TUT-05). origin=auto when added by a tutor assignment, manual by the admin.
 *
 * @property int $id
 * @property int $user_id
 * @property int $cycle_id
 * @property TutorCycleOrigin $origin
 */
class TutorCycle extends Pivot
{
    protected $table = 'tutor_cycles';

    public $incrementing = true;

    /** @var list<string> */
    protected $fillable = ['user_id', 'cycle_id', 'origin'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['origin' => TutorCycleOrigin::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Cycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }
}
