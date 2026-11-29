<?php

namespace App\Domain\Exports\Models;

use App\Domain\Exports\Enums\ExportKind;
use App\Domain\Exports\Enums\ExportStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * E16 · a generated Excel export (ADR-0021). Only its requester downloads it, while it is ready
 * and not expired. filters are encrypted at rest (a search may hold a DNI). The file is on the
 * private disk; path always comes from here, never from the request (SEC-18).
 *
 * @property int $id
 * @property int $user_id
 * @property ExportKind $kind
 * @property ExportStatus $status
 * @property array<string, mixed>|null $filters
 * @property string $disk
 * @property string|null $path
 * @property string|null $file_name
 * @property int|null $rows
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable $created_at
 */
class DataExport extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'kind', 'filters', 'disk'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending', 'disk' => 'exports'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => ExportKind::class,
            'status' => ExportStatus::class,
            'filters' => 'encrypted:array',
            'rows' => 'integer',
            'finished_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDownloadable(?CarbonImmutable $now = null): bool
    {
        return $this->status === ExportStatus::Ready && $this->path !== null
            && $this->expires_at !== null && $this->expires_at->isAfter($now ?? CarbonImmutable::now());
    }

    /**
     * @param  Builder<DataExport>  $query
     * @return Builder<DataExport>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }
}
