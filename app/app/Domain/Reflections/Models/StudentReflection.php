<?php

namespace App\Domain\Reflections\Models;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\StudentReflectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Monthly reflection of the student (E12, RF-REF-01…04). One per placement and month.
 * Written by the student only; the tutor reads the submitted ones and adds a comment.
 *
 * Privacy (SEC-21): no LogsActivity trait — the content never reaches the activity log or the
 * logs; the actions record events with ids and the month only. Drafts are never shown to the tutor.
 *
 * @property int $id
 * @property int $placement_id
 * @property string $month YYYY-MM
 * @property array{done?: string|null, learned?: string|null, difficulties?: string|null}|null $answers
 * @property int|null $rating 1-5
 * @property bool $wants_meeting
 * @property CarbonImmutable|null $submitted_at
 * @property string|null $tutor_comment
 * @property CarbonImmutable|null $tutor_commented_at
 * @property int|null $tutor_commented_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class StudentReflection extends Model
{
    /** @use HasFactory<StudentReflectionFactory> */
    use HasFactory;

    /** The three guided questions (RF-REF-02), in display order. */
    public const QUESTIONS = ['done', 'learned', 'difficulties'];

    /** @var list<string> submitted_at and the tutor's comment are set by the actions only. */
    protected $fillable = ['placement_id', 'month', 'answers', 'rating', 'wants_meeting'];

    /** @var array<string, mixed> */
    protected $attributes = ['wants_meeting' => false];

    /** @var list<string> never serialised to the browser by accident */
    protected $hidden = ['answers', 'tutor_comment'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'rating' => 'integer',
            'wants_meeting' => 'boolean',
            'submitted_at' => 'immutable_datetime',
            'tutor_commented_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function answer(string $question): string
    {
        $value = $this->answers[$question] ?? null;

        return is_string($value) ? $value : '';
    }

    public function monthLabel(): string
    {
        return ReflectionMonths::label($this->month);
    }

    /** @return BelongsTo<Placement, $this> */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function commentedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_commented_by');
    }
}
