<?php

namespace App\Domain\Imports\Models;

use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRowResolution;
use App\Domain\Imports\Enums\ImportRowStatus;
use Database\Factories\ImportRowFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One parsed row of an import, shown in the preview (A-2, RF-IMP-02, UX-05).
 * `payload` holds personal data and is deleted with the retention purge (RF-RET-02).
 *
 * @property int $id
 * @property int $import_run_id
 * @property int $row_no
 * @property ImportRowAction $action
 * @property ImportRowStatus $status
 * @property array<string, mixed> $payload
 * @property array<int|string, mixed>|null $errors
 * @property ImportRowResolution|null $resolution
 * @property string|null $target_type
 * @property int|null $target_id
 */
class ImportRow extends Model
{
    /** @use HasFactory<ImportRowFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['import_run_id', 'row_no', 'action', 'status', 'payload', 'errors', 'resolution', 'target_type', 'target_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'action' => ImportRowAction::class,
            'status' => ImportRowStatus::class,
            'resolution' => ImportRowResolution::class,
            'payload' => 'encrypted:array',
            'errors' => 'array',
            'row_no' => 'integer',
        ];
    }

    /** @return BelongsTo<ImportRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ImportRun::class, 'import_run_id');
    }

    /** @return MorphTo<Model, $this> */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
