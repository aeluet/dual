<?php

namespace App\Domain\Retention\Models;

use App\Domain\Retention\Enums\PurgeRunMode;
use App\Domain\Retention\Enums\PurgeRunStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * One execution of `dual:purge` (RF-RET-02, ADR-0021). Counts only, never personal data.
 * The first REAL run requires --confirm-first-run (C-6): see self::hasRealRun().
 *
 * @property int $id
 * @property PurgeRunMode $mode
 * @property PurgeRunStatus $status
 * @property CarbonImmutable $run_on
 * @property int $candidates
 * @property int $purged
 * @property array<string, int>|null $summary
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 */
class PurgeRun extends Model
{
    /** @var list<string> */
    protected $fillable = ['mode', 'status', 'run_on', 'candidates', 'purged', 'summary', 'started_at', 'finished_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mode' => PurgeRunMode::class,
            'status' => PurgeRunStatus::class,
            'run_on' => 'immutable_date',
            'candidates' => 'integer',
            'purged' => 'integer',
            'summary' => 'array',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    public static function hasRealRun(): bool
    {
        return self::query()->where('mode', PurgeRunMode::Real->value)->exists();
    }
}
