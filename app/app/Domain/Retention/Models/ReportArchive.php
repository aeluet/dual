<?php

namespace App\Domain\Retention\Models;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Retention\Enums\ReportArchiveStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\ReportArchiveFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * RF-INF-03: ZIP with the student reports of a cycle and academic year, built by
 * BuildReportArchive in the queue, kept on the private `archives` disk until expires_at,
 * downloaded only through ReportArchiveDownloadController (admin).
 *
 * @property int $id
 * @property int $academic_year_id
 * @property int $cycle_id
 * @property int|null $requested_by
 * @property ReportArchiveStatus $status
 * @property string|null $disk
 * @property string|null $path
 * @property int|null $size
 * @property int $placements_count
 * @property int $reports_generated
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $created_at
 */
class ReportArchive extends Model
{
    /** @use HasFactory<ReportArchiveFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['academic_year_id', 'cycle_id', 'requested_by', 'status', 'disk', 'path', 'size', 'placements_count', 'reports_generated', 'expires_at'];

    /** @var list<string> */
    protected $hidden = ['disk', 'path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ReportArchiveStatus::class,
            'size' => 'integer',
            'placements_count' => 'integer',
            'reports_generated' => 'integer',
            'expires_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function isDownloadable(): bool
    {
        return $this->status === ReportArchiveStatus::Ready
            && $this->path !== null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    /**
     * @param  Builder<ReportArchive>  $query
     * @return Builder<ReportArchive>
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')->where('expires_at', '<=', now());
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Cycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
