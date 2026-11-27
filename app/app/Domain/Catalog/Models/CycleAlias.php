<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Shared\Normalizers\CycleName;
use Database\Factories\CycleAliasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alternative names of a cycle in the Excel files (RF-IMP-10). `alias` is always stored normalised.
 *
 * @property int $id
 * @property int $cycle_id
 * @property string $alias
 * @property AliasSource $source
 */
class CycleAlias extends Model
{
    /** @use HasFactory<CycleAliasFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['cycle_id', 'alias', 'source'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['source' => AliasSource::class];
    }

    protected static function booted(): void
    {
        static::saving(function (CycleAlias $alias): void {
            $alias->alias = CycleName::normalize($alias->alias);
        });
    }

    /**
     * @param  Builder<CycleAlias>  $query
     * @return Builder<CycleAlias>
     */
    public function scopeMatching(Builder $query, string $rawName): Builder
    {
        return $query->where('alias', CycleName::normalize($rawName));
    }

    /** Resolve a raw Excel cycle name to its cycle, or null. */
    public static function resolve(string $rawName): ?Cycle
    {
        return self::query()->matching($rawName)->with('cycle')->first()?->cycle;
    }

    /** @return BelongsTo<Cycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }
}
