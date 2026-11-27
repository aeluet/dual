<?php

namespace App\Domain\Imports\Models;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\ImportRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Import log (RF-IMP-08, ADR-06). Rows live in import_rows (A-2).
 *
 * @property int $id
 * @property ImportKind $kind
 * @property int|null $user_id
 * @property int|null $cycle_id
 * @property string $original_name
 * @property string|null $stored_path
 * @property ImportRunStatus $status
 * @property array<string, mixed>|null $summary
 * @property string|null $failure
 * @property CarbonImmutable|null $parsed_at
 * @property CarbonImmutable|null $applied_at
 * @property CarbonImmutable $created_at
 */
class ImportRun extends Model
{
    /** @use HasFactory<ImportRunFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['kind', 'user_id', 'cycle_id', 'original_name', 'stored_path', 'status', 'summary', 'failure', 'parsed_at', 'applied_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => ImportKind::class,
            'status' => ImportRunStatus::class,
            'summary' => 'array',
            'parsed_at' => 'immutable_datetime',
            'applied_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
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

    /** @return HasMany<ImportRow, $this> */
    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class)->orderBy('row_no');
    }
}
