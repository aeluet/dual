<?php

namespace App\Livewire\Reflections;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Actions\SaveReflection;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionData;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Domain\Tasks\TaskStateResolver;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Guided monthly reflection of the student (E12, RF-REF-01…03). Route student.reflections.edit:
 * /student/reflections/{placement}/{month}. Save as draft or submit; editable until the last day of
 * the month, read only afterwards (ReflectionPolicy). "¿Quieres hablar con tu tutor?" = yes creates
 * a task for the tutor (SaveReflection). Single column, full-width fields: usable at 320 px (UX-07).
 */
#[Layout('components.layouts.app')]
class Form extends Component
{
    #[Locked]
    public int $placementId;

    #[Locked]
    public string $month;

    public string $done = '';

    public string $learned = '';

    public string $difficulties = '';

    public string $rating = '';

    public string $wants_meeting = 'no';

    public function mount(int|string $placement, string $month): void
    {
        abort_unless((bool) config('dual.features.reflections'), 404);
        $this->placementId = (int) $placement;
        $placement = $this->placement();
        abort_unless(ReflectionMonths::isValid($month) && ReflectionMonths::belongsTo($placement, $month), 404);
        $this->month = $month;

        $reflection = $this->reflection();
        $reflection !== null
            ? $this->authorize('view', $reflection)
            : $this->authorize('viewAny', [StudentReflection::class, $placement]);
        abort_unless($placement->belongsToStudentUser($this->user()), 403);

        if ($reflection !== null) {
            $this->done = $reflection->answer('done');
            $this->learned = $reflection->answer('learned');
            $this->difficulties = $reflection->answer('difficulties');
            $this->rating = $reflection->rating !== null ? (string) $reflection->rating : '';
            $this->wants_meeting = $reflection->wants_meeting ? 'yes' : 'no';
        }
    }

    public function saveDraft(SaveReflection $save): void
    {
        $this->authorizeWrite();
        $this->validate($this->rules(false), [], $this->validationAttributes());

        $reflection = $save($this->placement(), $this->month, $this->data(), false, $this->user());

        $this->dispatch('announce', message: __($reflection->isSubmitted() ? 'reflections.form.updated' : 'reflections.form.draft_saved'), level: 'success');
    }

    public function submit(SaveReflection $save): void
    {
        $this->authorizeWrite();
        $this->validate($this->rules(true), [], $this->validationAttributes());

        $wasSubmitted = $this->reflection()?->isSubmitted() ?? false;
        $save($this->placement(), $this->month, $this->data(), true, $this->user());

        $this->dispatch('announce', message: __($wasSubmitted ? 'reflections.form.updated' : 'reflections.form.submitted'), level: 'success');
    }

    private function authorizeWrite(): void
    {
        $reflection = $this->reflection();
        $reflection !== null
            ? $this->authorize('update', $reflection)
            : $this->authorize('create', [StudentReflection::class, $this->placement(), $this->month]);
    }

    /** @return array<string, mixed> */
    protected function rules(bool $submitting): array
    {
        $max = (int) config('dual.reflections.text_max', 3000);
        // A submitted reflection is always complete: changing it follows the submission rules.
        $required = $submitting || ($this->reflection()?->isSubmitted() ?? false);
        $text = [$required ? 'required' : 'nullable', 'string', 'max:'.$max];

        return [
            'done' => $text,
            'learned' => $text,
            'difficulties' => $text,
            'rating' => [$required ? 'required' : 'nullable', 'in:1,2,3,4,5'],
            'wants_meeting' => ['required', 'in:yes,no'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attrs = [];
        foreach (['done', 'learned', 'difficulties', 'rating', 'wants_meeting'] as $field) {
            $attrs[$field] = (string) __('reflections.fields.'.$field);
        }

        return $attrs;
    }

    private function data(): ReflectionData
    {
        return new ReflectionData(
            done: $this->done,
            learned: $this->learned,
            difficulties: $this->difficulties,
            rating: $this->rating !== '' ? (int) $this->rating : null,
            wantsMeeting: $this->wants_meeting === 'yes',
        );
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    private function placement(): Placement
    {
        return Placement::visibleTo($this->user())->findOrFail($this->placementId);
    }

    private function reflection(): ?StudentReflection
    {
        return StudentReflection::query()
            ->where('placement_id', $this->placementId)
            ->where('month', $this->month)
            ->first();
    }

    public function render(TaskStateResolver $states): View
    {
        $placement = $this->placement();
        $reflection = $this->reflection();
        $reflection !== null
            ? $this->authorize('view', $reflection)
            : $this->authorize('viewAny', [StudentReflection::class, $placement]);

        $user = $this->user();
        $editable = $reflection !== null
            ? $user->can('update', $reflection)
            : $user->can('create', [StudentReflection::class, $placement, $this->month]);
        $state = ReflectionMonths::state($this->month, $reflection);
        $deadline = ReflectionMonths::deadline($this->month);

        return view('livewire.reflections.form', [
            'reflection' => $reflection,
            'editable' => $editable,
            'state' => $state,
            'deadline' => $deadline,
            'deadlineState' => $editable && ! ($reflection?->isSubmitted() ?? false)
                ? $states->forDate($deadline, false, CarbonImmutable::now())
                : null,
            'monthLabel' => ReflectionMonths::label($this->month),
            'questions' => StudentReflection::QUESTIONS,
            'ratings' => range(1, 5),
            'textMax' => (int) config('dual.reflections.text_max', 3000),
        ])->title((string) __('reflections.form.title', ['month' => ReflectionMonths::label($this->month)]));
    }
}
