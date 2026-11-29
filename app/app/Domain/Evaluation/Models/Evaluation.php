<?php

namespace App\Domain\Evaluation\Models;

use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Casts\GradeCast;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Exceptions\EvaluationIsClosed;
use App\Domain\Evaluation\Exceptions\EvaluationNeedsSignedFicha;
use App\Domain\Evaluation\Exceptions\InvalidEvaluationTransition;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Shared\ValueObjects\Grade;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Final evaluation of a placement (ebaluazioa, RF-EVA-*): one per placement.
 *
 * Invariants enforced whoever saves the model:
 *  - status changes only along draft → completed → closed (completed → draft to correct it);
 *  - closing needs the signed ficha uploaded as a document (signed_document_id);
 *  - a closed evaluation (and its grades) is never edited nor deleted through Eloquent.
 * `status` is not mass assignable: set it explicitly (E13 actions) and the guard checks it.
 *
 * @property int $id
 * @property int $placement_id
 * @property EvaluationStatus $status
 * @property int|null $instructor_id
 * @property int|null $tutor_id
 * @property string|null $global_comment
 * @property CarbonImmutable|null $evaluated_on
 * @property Grade|null $competency_avg
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $closed_at
 * @property int|null $signed_document_id
 */
class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'placement_id', 'instructor_id', 'tutor_id', 'global_comment', 'evaluated_on',
        'competency_avg', 'signed_document_id',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => EvaluationStatus::class,
            'evaluated_on' => 'immutable_date',
            'competency_avg' => GradeCast::class,
            'completed_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Evaluation $evaluation): void {
            $original = $evaluation->exists ? $evaluation->originalStatus() : EvaluationStatus::Draft;

            if ($evaluation->exists && $original === EvaluationStatus::Closed && $evaluation->isDirty()) {
                throw EvaluationIsClosed::make($evaluation->id);
            }

            if (! $evaluation->exists && $evaluation->status !== EvaluationStatus::Draft) {
                throw InvalidEvaluationTransition::make(EvaluationStatus::Draft, $evaluation->status);
            }

            if ($evaluation->exists && $evaluation->isDirty('status')) {
                if (! $original->canTransitionTo($evaluation->status)) {
                    throw InvalidEvaluationTransition::make($original, $evaluation->status);
                }
                $evaluation->stampTransition();
            }
        });

        static::deleting(function (Evaluation $evaluation): void {
            if ($evaluation->originalStatus() === EvaluationStatus::Closed) {
                throw EvaluationIsClosed::make($evaluation->id);
            }
        });
    }

    public function isClosed(): bool
    {
        return $this->status === EvaluationStatus::Closed;
    }

    /** Grades and texts can be changed (draft or completed). */
    public function isEditable(): bool
    {
        return ! $this->isClosed();
    }

    public function getActivitylogOptions(): LogOptions
    {
        // The global comment is free text: not copied into the audit log (minimisation).
        return LogOptions::defaults()
            ->logOnly(['status', 'evaluated_on', 'instructor_id', 'tutor_id', 'competency_avg', 'signed_document_id'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('placements');
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** @return BelongsTo<Instructor, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    /** @return BelongsTo<Document, $this> */
    public function signedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'signed_document_id');
    }

    /** @return HasMany<EvaluationModuleGrade, $this> */
    public function moduleGrades(): HasMany
    {
        return $this->hasMany(EvaluationModuleGrade::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<EvaluationCompetencyGrade, $this> */
    public function competencyGrades(): HasMany
    {
        return $this->hasMany(EvaluationCompetencyGrade::class);
    }

    private function originalStatus(): EvaluationStatus
    {
        $raw = $this->getRawOriginal('status');

        return $raw instanceof EvaluationStatus ? $raw : EvaluationStatus::from((string) $raw);
    }

    private function stampTransition(): void
    {
        if ($this->status === EvaluationStatus::Completed) {
            $this->completed_at = CarbonImmutable::now();
        }

        if ($this->status === EvaluationStatus::Draft) {
            $this->completed_at = null;
        }

        if ($this->status === EvaluationStatus::Closed) {
            if ($this->signed_document_id === null) {
                throw EvaluationNeedsSignedFicha::make($this->id);
            }
            $this->closed_at = CarbonImmutable::now();
        }
    }
}
