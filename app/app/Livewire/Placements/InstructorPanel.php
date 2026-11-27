<?php

namespace App\Livewire\Placements;

use App\Domain\Placements\Actions\ChangeInstructor;
use App\Domain\Placements\Actions\UpdateInstructor;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\InstructorData;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Company instructor (RF-INS-01…04). Admin and own tutor add, correct or change it; the
 * student only reads. Changing keeps the history (ChangeInstructor). The form always shows
 * the GDPR notice: the instructor does not use the app but their data are processed (C-8).
 * Correcting the current instructor needs Instructor::update: a tutor cannot edit one that is
 * also current in another tutor's file, but may change to a new one (ADR-0017).
 */
class InstructorPanel extends Component
{
    #[Locked]
    public Placement $placement;

    /** '' (closed) | 'edit' (correct current) | 'change' (another person) */
    public string $mode = '';

    /** existing instructor of the same company chosen in "change" mode, '' = new one */
    public string $existingId = '';

    /** @var array<string, string|null> */
    public array $form = ['first_name' => '', 'last_names' => '', 'phone' => '', 'email' => '', 'position' => ''];

    public function mount(): void
    {
        $this->authorize('view', $this->placement);
    }

    private function current(): ?Instructor
    {
        $assignment = $this->placement->currentInstructorAssignment()->with('instructor')->first();

        return $assignment?->instructor;
    }

    public function open(string $mode): void
    {
        $this->authorize('manageInstructor', $this->placement);
        $current = $this->current();
        if ($mode === 'edit' && $current !== null) {
            $this->authorize('update', $current);
        }

        $this->mode = $mode === 'edit' && $current !== null ? 'edit' : 'change';
        $this->existingId = '';
        $this->form = $this->mode === 'edit' && $current !== null
            ? ['first_name' => $current->first_name, 'last_names' => $current->last_names, 'phone' => $current->phone, 'email' => $current->email, 'position' => $current->position]
            : ['first_name' => '', 'last_names' => '', 'phone' => '', 'email' => '', 'position' => ''];
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->mode = '';
        $this->resetValidation();
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $new = $this->mode === 'edit' || $this->existingId === '';

        return [
            'existingId' => ['nullable', Rule::exists('instructors', 'id')->where('company_id', $this->placement->company_id)],
            'form.first_name' => [$new ? 'required' : 'nullable', 'string', 'max:255'],
            'form.last_names' => [$new ? 'required' : 'nullable', 'string', 'max:255'],
            'form.phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +()\-.]{6,30}$/'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.position' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attrs = ['existingId' => (string) __('placement_file.instructor.existing')];
        foreach (array_keys($this->form) as $field) {
            $attrs['form.'.$field] = (string) __('placement_file.instructor.fields.'.$field);
        }

        return $attrs;
    }

    public function save(ChangeInstructor $change, UpdateInstructor $update): void
    {
        $this->authorize('manageInstructor', $this->placement);
        $this->validate();

        /** @var User $user */
        $user = auth()->user();
        $data = new InstructorData(
            firstName: trim((string) $this->form['first_name']),
            lastNames: trim((string) $this->form['last_names']),
            phone: filled($this->form['phone']) ? trim((string) $this->form['phone']) : null,
            email: filled($this->form['email']) ? mb_strtolower(trim((string) $this->form['email'])) : null,
            position: filled($this->form['position']) ? trim((string) $this->form['position']) : null,
        );

        $current = $this->current();
        if ($this->mode === 'edit' && $current !== null) {
            $this->authorize('update', $current);
            $update($current, $data);
        } elseif ($this->existingId !== '') {
            $change($this->placement, Instructor::query()->findOrFail((int) $this->existingId), $user);
        } else {
            $change($this->placement, $data, $user);
        }

        $this->mode = '';
        $this->dispatch('placement-updated');
        $this->dispatch('announce', message: __('placement_file.instructor.saved'), level: 'success');
    }

    public function render(): View
    {
        $this->authorize('view', $this->placement);
        /** @var User $user */
        $user = auth()->user();
        $current = $this->current();
        $canManage = $user->can('manageInstructor', $this->placement);

        return view('livewire.placements.instructor-panel', [
            'current' => $current,
            'canManage' => $canManage && $this->placement->company_id !== null,
            'canEditCurrent' => $canManage && $current !== null && $user->can('update', $current),
            'history' => $canManage
                ? $this->placement->instructorAssignments()->with('instructor:id,first_name,last_names')->get()
                : collect(),
            'others' => $this->mode === 'change' && $this->placement->company_id !== null
                ? Instructor::query()->where('company_id', $this->placement->company_id)
                    ->when($current !== null, fn ($q) => $q->whereKeyNot($current->id))
                    ->orderBy('last_names')->get(['id', 'first_name', 'last_names'])
                : collect(),
        ]);
    }
}
