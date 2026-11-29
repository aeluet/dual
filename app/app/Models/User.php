<?php

namespace App\Models;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\TutorCycle;
use App\Domain\Digest\Models\WeeklyDigest;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property bool $active
 * @property string $locale
 * @property Carbon|null $last_login_at
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $two_factor_confirmed_at
 * @property bool $weekly_digest
 * @property string|null $sso_provider
 * @property string|null $sso_subject
 * @property Carbon|null $sso_linked_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * Roles are never mass assignable (RF-ROL-03); neither are `active` or 2FA columns.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'locale',
    ];

    /** @var array<string, mixed> E16: the weekly digest is on unless the user opts out. */
    protected $attributes = ['weekly_digest' => true];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
            'weekly_digest' => 'boolean',
            'sso_linked_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isTutor(): bool
    {
        return $this->hasRole(Role::Tutor->value);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(Role::Student->value);
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** @return HasMany<Placement, $this> Placements this user currently tutors (ADR-08). */
    public function tutoredPlacements(): HasMany
    {
        return $this->hasMany(Placement::class, 'tutor_id');
    }

    /** @return HasMany<WeeklyDigest, $this> E16 · RF-TAR-07 digests already sent (one per week). */
    public function weeklyDigests(): HasMany
    {
        return $this->hasMany(WeeklyDigest::class);
    }

    /** @return HasOne<Student, $this> */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /** @return BelongsToMany<Cycle, $this, TutorCycle> */
    public function cycles(): BelongsToMany
    {
        return $this->belongsToMany(Cycle::class, 'tutor_cycles')
            ->using(TutorCycle::class)
            ->withPivot(['id', 'origin'])
            ->withTimestamps();
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
