<?php

namespace App\Livewire\Placements;

use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Actions\AssignTutor;
use App\Domain\Placements\Actions\ComputeTutorWorkload;
use App\Domain\Placements\Actions\SuggestTutors;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Tutor of the file (RF-TUT-01…04): current tutor + history for admin and tutor;
 * the admin assigns or changes it individually, with each tutor's workload and a
 * suggestion (RF-TUT-02/03). Changing the tutor asks for confirmation (UX-04).
 */
class TutorPanel extends Component
{
    #[Locked]
    public Placement $placement;

    public string $tutorId = '';

    public function mount(): void
    {
        $this->authorize('view', $this->placement);
    }

    /** Step 1: validate and confirm. */
    public function prepare(): void
    {
        $this->authorize('assignTutor', $this->placement);
        $this->validate(['tutorId' => ['required', 'integer', Rule::in($this->tutorIds())]], [], ['tutorId' => (string) __('tutors.fields.tutor')]);

        if ((int) $this->tutorId === $this->placement->tutor_id) {
            $this->addError('tutorId', (string) __('tutors.assign.same_tutor'));

            return;
        }

        $this->dispatch('dialog-open', id: 'confirm-tutor-'.$this->placement->id);
    }

    public function assign(AssignTutor $assign): void
    {
        $this->authorize('assignTutor', $this->placement);
        $this->validate(['tutorId' => ['required', 'integer', Rule::in($this->tutorIds())]]);

        /** @var User $admin */
        $admin = auth()->user();
        $tutor = User::query()->findOrFail((int) $this->tutorId);

        $assign($this->placement, $tutor, $admin);
        $this->placement->refresh();
        $this->tutorId = '';

        $this->dispatch('placement-updated');
        $this->dispatch('announce', message: __('tutors.assign.done_one', ['name' => $tutor->name]), level: 'success');
    }

    /** @return list<int> */
    private function tutorIds(): array
    {
        return User::query()->role(Role::Tutor->value)->where('active', true)->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /** Name for the confirmation dialog: only active tutors, only for users who may assign (A1). */
    private function selectedTutorName(): string
    {
        if ($this->tutorId === '' || ! in_array((int) $this->tutorId, $this->tutorIds(), true)) {
            return '';
        }

        return (string) User::query()->whereKey((int) $this->tutorId)->value('name');
    }

    public function render(ComputeTutorWorkload $workload, SuggestTutors $suggest): View
    {
        $this->authorize('view', $this->placement);
        /** @var User $user */
        $user = auth()->user();
        $canSee = $user->can('viewHistory', $this->placement);
        $canAssign = $user->can('assignTutor', $this->placement);

        $options = [];
        $suggestions = [];
        if ($canAssign) {
            $loads = $workload();
            $tutors = User::query()->role(Role::Tutor->value)->where('active', true)->orderBy('name')->get(['id', 'name']);
            $names = $tutors->pluck('name', 'id');
            foreach ($tutors as $tutor) {
                $options[$tutor->id] = (string) trans_choice('tutors.workload.option', $loads[$tutor->id] ?? 0, ['name' => $tutor->name, 'count' => $loads[$tutor->id] ?? 0]);
            }
            foreach ($suggest([$this->placement]) as $s) {
                if ($s['tutor_id'] !== $this->placement->tutor_id && $names->has($s['tutor_id'])) {
                    $suggestions[] = $s + ['name' => $names[$s['tutor_id']]];
                }
            }
        }

        return view('livewire.placements.tutor-panel', [
            'canSee' => $canSee,
            'canAssign' => $canAssign,
            'history' => $canSee ? $this->placement->tutorAssignments()->with(['tutor:id,name', 'assigner:id,name'])->get() : collect(),
            'current' => $this->placement->tutor_id !== null ? User::query()->find($this->placement->tutor_id, ['id', 'name', 'email']) : null,
            'options' => $options,
            'suggestions' => $suggestions,
            'selectedTutorName' => $canAssign ? $this->selectedTutorName() : '',
        ]);
    }
}
