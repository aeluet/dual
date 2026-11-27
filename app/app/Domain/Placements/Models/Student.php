<?php

namespace App\Domain\Placements\Models;

use App\Domain\Placements\Observers\StudentObserver;
use App\Domain\Shared\Normalizers\Dni;
use App\Domain\Shared\Normalizers\PersonName;
use App\Domain\Shared\Security\DniHasher;
use App\Models\User;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student. `dni` is encrypted at rest; `dni_hash` is the blind index used for
 * lookups and uniqueness (ADR-12). Never log or display the DNI in clear.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $dni
 * @property string $dni_hash
 * @property string $first_name
 * @property string $last_name_1
 * @property string|null $last_name_2
 * @property string $match_name
 * @property string|null $sex
 * @property string|null $email
 * @property-read string $full_name
 */
#[ObservedBy(StudentObserver::class)]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['dni', 'first_name', 'last_name_1', 'last_name_2', 'sex', 'email'];

    /** @var list<string> */
    protected $hidden = ['dni', 'dni_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['dni' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::saving(function (Student $student): void {
            if ($student->isDirty('dni')) {
                $student->dni = Dni::normalize($student->dni);
                $student->dni_hash = app(DniHasher::class)->hash($student->dni);
            }

            $student->match_name = PersonName::matchKey($student->last_name_1, $student->last_name_2, $student->first_name);
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        // No DNI in the audit log (SEC-21, RF-EXP-04).
        return LogOptions::defaults()
            ->logOnly(['first_name', 'last_name_1', 'last_name_2', 'sex', 'email', 'user_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('placements');
    }

    /**
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function scopeWhereDni(Builder $query, string $dni): Builder
    {
        return $query->where('dni_hash', app(DniHasher::class)->hash($dni));
    }

    public static function findByDni(string $dni): ?self
    {
        return self::query()->whereDni($dni)->first();
    }

    /** "Last1 Last2, First" */
    public function getFullNameAttribute(): string
    {
        return trim($this->last_name_1.' '.($this->last_name_2 ?? '')).', '.$this->first_name;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Placement, $this> */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }
}
