<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Placements\Models\Placement;
use Carbon\CarbonImmutable;
use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property int $start_year
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property CarbonImmutable|null $closed_at
 */
class AcademicYear extends Model
{
    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['code', 'start_year', 'starts_on', 'ends_on', 'closed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'closed_at' => 'immutable_datetime',
        ];
    }

    /** "2026" → "2026-27" (spec §7.1, CURSO_ACADEMICO). */
    public static function codeFor(int $startYear): string
    {
        return sprintf('%d-%02d', $startYear, ($startYear + 1) % 100);
    }

    /** Academic years run from 1 September to 30 June by default. */
    public static function startYearFor(CarbonImmutable $date): int
    {
        return $date->month >= 9 ? $date->year : $date->year - 1;
    }

    /**
     * @param  Builder<AcademicYear>  $query
     * @return Builder<AcademicYear>
     */
    public function scopeCurrent(Builder $query, ?CarbonImmutable $today = null): Builder
    {
        return $query->where('start_year', self::startYearFor($today ?? CarbonImmutable::today()));
    }

    /** @return HasMany<Placement, $this> */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }
}
