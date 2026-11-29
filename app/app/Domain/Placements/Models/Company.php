<?php

namespace App\Domain\Placements\Models;

use App\Domain\Placements\Exceptions\CompanyDeletionForbidden;
use App\Domain\Shared\Normalizers\Cif;
use App\Domain\Shared\Normalizers\CompanyName;
use Carbon\CarbonImmutable;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Company. Never deleted (RF-RET-04): the app offers no delete and the DB restricts it.
 * is_natural_person flags self-employed NIF/NIE identifiers (C-7).
 *
 * @property int $id
 * @property string $cif
 * @property string $name
 * @property string $name_normalized
 * @property string|null $territory
 * @property bool $is_natural_person
 * @property CarbonImmutable|null $pseudonymised_at
 */
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['cif', 'name', 'territory'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_natural_person' => 'boolean', 'pseudonymised_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Company $company): void {
            $company->cif = Cif::normalize($company->cif);
            $company->is_natural_person = Cif::isNaturalPerson($company->cif);
            $company->name_normalized = CompanyName::normalize($company->name);
        });

        // RF-RET-04: companies are never deleted, not even through Eloquent (the FKs restrict it too).
        static::deleting(function (): never {
            throw new CompanyDeletionForbidden;
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['cif', 'name', 'territory'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('placements');
    }

    /** @return HasMany<Placement, $this> */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /** @return HasMany<Instructor, $this> */
    public function instructors(): HasMany
    {
        return $this->hasMany(Instructor::class);
    }
}
