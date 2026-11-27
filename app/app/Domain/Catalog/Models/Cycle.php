<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\CycleLevel;
use App\Models\User;
use Database\Factories\CycleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name_eu
 * @property CycleLevel $level
 * @property bool $active
 */
class Cycle extends Model
{
    /** @use HasFactory<CycleFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['code', 'name_eu', 'level', 'active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'level' => CycleLevel::class,
            'active' => 'boolean',
        ];
    }

    /** @return HasMany<CycleAlias, $this> */
    public function aliases(): HasMany
    {
        return $this->hasMany(CycleAlias::class);
    }

    /** @return HasMany<Module, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('number');
    }

    /** @return BelongsToMany<User, $this, TutorCycle> */
    public function tutors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tutor_cycles')
            ->using(TutorCycle::class)
            ->withPivot(['id', 'origin'])
            ->withTimestamps();
    }
}
