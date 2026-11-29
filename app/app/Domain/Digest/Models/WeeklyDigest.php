<?php

namespace App\Domain\Digest\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * E16 · RF-TAR-07: the digest a tutor got for a week (unique user_id + week_start = idempotent).
 * counts holds numbers only.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $week_start
 * @property array<string, int>|null $counts
 * @property CarbonImmutable|null $sent_at
 */
class WeeklyDigest extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'week_start', 'counts', 'sent_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'week_start' => 'immutable_date',
            'counts' => 'array',
            'sent_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
