<?php

namespace App\Domain\Placements\Models;

use Database\Factories\InstructorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Company instructor. Not a user of the app (C-8). Phone encrypted at rest (SEC-12).
 *
 * @property int $id
 * @property int $company_id
 * @property string $first_name
 * @property string $last_names
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $position
 * @property-read string $full_name
 */
class Instructor extends Model
{
    /** @use HasFactory<InstructorFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['company_id', 'first_name', 'last_names', 'phone', 'email', 'position'];

    /** @var list<string> */
    protected $hidden = ['phone'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['phone' => 'encrypted'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['first_name', 'last_names', 'email', 'position'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('placements');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_names);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return HasMany<PlacementInstructor, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(PlacementInstructor::class);
    }
}
