<?php

namespace App\Domain\Documents\Models;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Placement document on the private disk (RF-DOC-*, SEC-17/18).
 * Download only through DocumentDownloadController (E8).
 *
 * @property int $id
 * @property int $placement_id
 * @property DocumentType $type
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 * @property int $version
 * @property int|null $uploaded_by
 */
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['placement_id', 'type', 'disk', 'path', 'original_name', 'mime', 'size', 'version', 'uploaded_by'];

    /** @var list<string> */
    protected $hidden = ['disk', 'path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => DocumentType::class, 'size' => 'integer', 'version' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['type', 'original_name', 'version'])->dontLogEmptyChanges()->useLogName('placements');
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
