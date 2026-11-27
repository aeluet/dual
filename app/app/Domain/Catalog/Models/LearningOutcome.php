<?php

namespace App\Domain\Catalog\Models;

use Database\Factories\LearningOutcomeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * IE (ikaskuntza emaitza). Basque only (RF-CAT-06, UX-12): render with lang="eu".
 *
 * @property int $id
 * @property int $module_id
 * @property int $number
 * @property string $text_eu
 * @property bool $active
 */
class LearningOutcome extends Model
{
    /** @use HasFactory<LearningOutcomeFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['module_id', 'number', 'text_eu', 'active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['number' => 'integer', 'active' => 'boolean'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('catalog');
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
