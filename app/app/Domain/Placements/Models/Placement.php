<?php

namespace App\Domain\Placements\Models;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Placements\Enums\ContractType;
use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Observers\PlacementObserver;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\PlacementFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Placement (expediente): one student, one academic year, one company (§8.2).
 *
 * ALWAYS query through Placement::visibleTo($user) outside app/Domain (RF-ROL-01).
 * An arch test forbids Placement::query()/all() in app/Livewire and app/Http.
 *
 * @property int $id
 * @property int $student_id
 * @property int $academic_year_id
 * @property int $cycle_id
 * @property int|null $company_id
 * @property int|null $tutor_id
 * @property Modality $modality
 * @property ContractType|null $contract_type
 * @property PlacementSource $source
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property PlacementStatus $status
 * @property CarbonImmutable|null $withdrawn_on
 * @property string|null $withdrawal_reason
 * @property string|null $prior_company_cif
 * @property string|null $prior_company_name
 * @property CarbonImmutable|null $prior_starts_on
 * @property CarbonImmutable|null $prior_ends_on
 * @property int|null $prior_hours
 * @property array<string, mixed>|null $raw_import
 * @property list<string>|null $imported_fields
 * @property InvitationStatus $invitation_status
 * @property CarbonImmutable|null $invitation_sent_at
 * @property int|null $invitation_sent_by
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $purge_after
 * @property CarbonImmutable|null $purge_notified_at
 */
#[ObservedBy(PlacementObserver::class)]
class Placement extends Model
{
    /** @use HasFactory<PlacementFactory> */
    use HasFactory;

    use LogsActivity;

    /**
     * tutor_id, status, invitation_*, completed_at and purge_after are NOT fillable:
     * they change only through domain actions (AssignTutor, ComputeStatus, InviteUser...).
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id', 'academic_year_id', 'cycle_id', 'company_id',
        'modality', 'contract_type', 'source', 'starts_on', 'ends_on',
        'withdrawn_on', 'withdrawal_reason',
        'prior_company_cif', 'prior_company_name', 'prior_starts_on', 'prior_ends_on', 'prior_hours',
        'raw_import', 'imported_fields',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pendiente_inicio',
        'invitation_status' => 'none',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'modality' => Modality::class,
            'contract_type' => ContractType::class,
            'source' => PlacementSource::class,
            'status' => PlacementStatus::class,
            'invitation_status' => InvitationStatus::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'withdrawn_on' => 'immutable_date',
            'prior_starts_on' => 'immutable_date',
            'prior_ends_on' => 'immutable_date',
            'prior_hours' => 'integer',
            'raw_import' => 'array',
            'imported_fields' => 'array',
            'invitation_sent_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'purge_after' => 'immutable_date',
            'purge_notified_at' => 'immutable_datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'cycle_id', 'company_id', 'tutor_id', 'modality', 'contract_type', 'starts_on', 'ends_on',
                'status', 'withdrawn_on', 'withdrawal_reason', 'invitation_status',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('placements');
    }

    /**
     * The single authorisation scope for placements (RF-ROL-01):
     * admin → all; tutor → placements whose current tutor is the user (ADR-08);
     * student → their own placements. Roles combine with OR.
     *
     * @param  Builder<Placement>  $query
     * @return Builder<Placement>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $isTutor = $user->isTutor();
        $isStudent = $user->isStudent();

        if (! $isTutor && ! $isStudent) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($user, $isTutor, $isStudent): void {
            if ($isTutor) {
                $q->orWhere('placements.tutor_id', $user->id);
            }
            if ($isStudent) {
                $q->orWhereIn('placements.student_id', Student::query()->select('id')->where('user_id', $user->id));
            }
        });
    }

    public function isTutoredBy(User $user): bool
    {
        return $this->tutor_id !== null && $this->tutor_id === $user->id && $user->isTutor();
    }

    public function belongsToStudentUser(User $user): bool
    {
        if (! $user->isStudent()) {
            return false;
        }

        return Student::query()->whereKey($this->student_id)->where('user_id', $user->id)->exists();
    }

    public function isFieldImported(string $field): bool
    {
        return in_array($field, $this->imported_fields ?? [], true);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Cycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<User, $this> Current tutor (ADR-08). History in tutorAssignments(). */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    /** @return HasMany<PlacementPeriod, $this> */
    public function periods(): HasMany
    {
        return $this->hasMany(PlacementPeriod::class)->orderBy('starts_on');
    }

    /** @return HasMany<PlacementTutor, $this> */
    public function tutorAssignments(): HasMany
    {
        return $this->hasMany(PlacementTutor::class)->orderBy('from_date');
    }

    /** @return HasMany<PlacementInstructor, $this> */
    public function instructorAssignments(): HasMany
    {
        return $this->hasMany(PlacementInstructor::class)->orderBy('from_date');
    }

    /** @return HasOne<PlacementInstructor, $this> */
    public function currentInstructorAssignment(): HasOne
    {
        return $this->hasOne(PlacementInstructor::class)->whereNull('to_date')->latestOfMany('from_date');
    }

    /** @return HasMany<Document, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** @return HasMany<FollowUp, $this> */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->orderBy('sequence');
    }

    /** @return HasOne<IndividualPlan, $this> Individual plan (E11, RF-PLA-*). */
    public function plan(): HasOne
    {
        return $this->hasOne(IndividualPlan::class);
    }

    /** @return HasOne<Evaluation, $this> Final evaluation (E13, RF-EVA-*): one per placement. */
    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class);
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
