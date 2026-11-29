<?php

namespace App\Domain\Evaluation\Models;

use App\Domain\Shared\ValueObjects\Grade;
use Database\Factories\EvaluationCompetencyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

/**
 * One of the 5 personal and social competencies of the ficha (RF-EVA-03), common to every
 * cycle and kept in the DB (EvaluationCompetencySeeder), not in code, in case the template changes.
 *
 * descriptors: bands over the 0–10 scale, as in the ficha (sheet 3):
 *   [{"min": 0, "max": 2, "eu": "…", "es": "…"}, {"min": 3, "max": 4, …}, …]
 *
 * @property int $id
 * @property int $position
 * @property string $key
 * @property string $name_eu
 * @property string $name_es
 * @property list<array{min: int, max: int, eu: string, es: string}> $descriptors
 * @property bool $active
 */
class EvaluationCompetency extends Model
{
    /** @use HasFactory<EvaluationCompetencyFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['position', 'key', 'name_eu', 'name_es', 'descriptors', 'active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer', 'descriptors' => 'array', 'active' => 'boolean'];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->where('active', true)->orderBy('position');
    }

    /** Name in the given locale ('eu' | 'es'), the UI locale by default. */
    public function name(?string $locale = null): string
    {
        return ($locale ?? App::getLocale()) === 'es' ? $this->name_es : $this->name_eu;
    }

    /**
     * Band that describes a grade (by its integer part: 7,5 → band 5–7).
     *
     * @return array{min: int, max: int, eu: string, es: string}|null
     */
    public function bandFor(Grade $grade): ?array
    {
        foreach ($this->descriptors as $band) {
            if ($grade->whole() >= $band['min'] && $grade->whole() <= $band['max']) {
                return $band;
            }
        }

        return null;
    }

    public function descriptorFor(Grade $grade, ?string $locale = null): ?string
    {
        $band = $this->bandFor($grade);

        return $band === null ? null : $band[($locale ?? App::getLocale()) === 'es' ? 'es' : 'eu'];
    }
}
