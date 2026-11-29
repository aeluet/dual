<?php

namespace App\Livewire\Reflections;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Actions\CommentReflection;
use App\Domain\Reflections\Enums\ReflectionState;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Reflexiones tab of the placement file (E12, RF-REF-01/03), also used on the student's
 * "Mis reflexiones" page:
 *
 *   <livewire:reflections.panel :placement="$placement" />
 *
 *  - student: every month of the placement with its state and a link to the form;
 *  - own tutor: the submitted reflections (drafts stay private) and a comment for each one;
 *  - admin: never (C-10, ReflectionPolicy).
 */
class Panel extends Component
{
    #[Locked]
    public int $placementId;

    /** @var array<string, string> reflection id => tutor comment being written */
    public array $comments = [];

    public function mount(Placement $placement): void
    {
        $this->authorize('viewAny', [StudentReflection::class, $placement]);
        $this->placementId = $placement->id;

        if ($placement->isTutoredBy($this->user())) {
            foreach ($this->reflections()->filter(fn (StudentReflection $r): bool => $r->isSubmitted()) as $reflection) {
                $this->comments[(string) $reflection->id] = (string) $reflection->tutor_comment;
            }
        }
    }

    public function saveComment(int $reflectionId, CommentReflection $comment): void
    {
        $reflection = StudentReflection::query()
            ->where('placement_id', $this->placement()->id)
            ->findOrFail($reflectionId);
        $this->authorize('comment', $reflection);

        $key = (string) $reflection->id;
        if (! array_key_exists($key, $this->comments)) {
            $this->comments[$key] = '';
        }
        $this->validate(
            ['comments.'.$key => ['nullable', 'string', 'max:'.(int) config('dual.reflections.text_max', 3000)]],
            [],
            ['comments.'.$key => (string) __('reflections.comment.label')],
        );

        $comment($reflection, $this->comments[$key], $this->user());

        $this->dispatch('announce', message: __('reflections.comment.saved', ['month' => $reflection->monthLabel()]), level: 'success');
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

    /** @return Collection<int, StudentReflection> */
    private function reflections(): Collection
    {
        return StudentReflection::query()
            ->where('placement_id', $this->placementId)
            ->orderBy('month')
            ->get();
    }

    public function render(): View
    {
        $placement = $this->placement();
        $this->authorize('viewAny', [StudentReflection::class, $placement]);
        $user = $this->user();
        $isTutor = $placement->isTutoredBy($user);
        $isStudent = ! $isTutor && $placement->belongsToStudentUser($user);

        $reflections = $this->reflections()->keyBy('month');
        $current = ReflectionMonths::current($placement);

        $rows = [];
        foreach (array_reverse(ReflectionMonths::forPlacement($placement)) as $month) {
            $reflection = $reflections->get($month);
            if ($isTutor && $reflection !== null && ! $reflection->isSubmitted()) {
                $reflection = null; // drafts are private to the student
            }
            $state = ReflectionMonths::state($month, $reflection);
            $rows[] = [
                'month' => $month,
                'label' => ReflectionMonths::label($month),
                'reflection' => $reflection,
                'state' => $state,
                'current' => $month === $current,
                'canOpen' => $isStudent && ($month === $current || $state === ReflectionState::Submitted),
            ];
        }

        return view('livewire.reflections.panel', [
            'placement' => $placement,
            'rows' => $rows,
            'isTutor' => $isTutor,
            'isStudent' => $isStudent,
            'textMax' => (int) config('dual.reflections.text_max', 3000),
        ]);
    }
}
