<?php

namespace App\Livewire\Admin\Tutors;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Actions\BulkAssignTutor;
use App\Domain\Placements\Actions\ComputeTutorWorkload;
use App\Domain\Placements\Actions\SuggestTutors;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\PlacementFilters;
use App\Livewire\Shared\Column;
use App\Livewire\Shared\DataTable;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;

/**
 * RF-TUT-01…03/06: bulk tutor assignment. Filters by year, cycle and company (and "without
 * tutor" by default), multiple selection, each tutor's workload, a suggestion that never
 * assigns by itself, confirmation (UX-04) and ONE email per tutor for the whole batch.
 *
 * @extends DataTable<Placement>
 */
#[Layout('components.layouts.app')]
class Assign extends DataTable
{
    #[Url(as: 'year', history: true)]
    public string $year = '';

    #[Url(as: 'cycle', history: true)]
    public string $cycle = '';

    #[Url(as: 'company', history: true)]
    public string $company = '';

    #[Url(as: 'tutor', history: true)]
    public string $tutor = PlacementFilters::NO_TUTOR;

    /** @var list<string> selected placement ids */
    public array $selected = [];

    public string $tutorId = '';

    public function mount(): void
    {
        parent::mount();
        if ($this->year === '') {
            $this->year = (string) (AcademicYear::query()->current()->value('id') ?? '');
        }
    }

    protected function authorizeAccess(): void
    {
        $this->authorize('assignTutor', Placement::class);
    }

    private function admin(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    private function filters(): PlacementFilters
    {
        return PlacementFilters::fromArray([
            'year' => $this->year, 'cycle' => $this->cycle, 'company' => $this->company, 'tutor' => $this->tutor,
        ]);
    }

    protected function query(): Builder
    {
        return $this->filters()->apply(Placement::visibleTo($this->admin()))
            ->join('students', 'students.id', '=', 'placements.student_id')
            ->leftJoin('companies', 'companies.id', '=', 'placements.company_id')
            ->select('placements.*')
            ->with(['student', 'cycle', 'company', 'tutor']);
    }

    protected function defaultSort(): string
    {
        return 'student';
    }

    protected function columns(): array
    {
        return [
            Column::make('select', (string) __('tutors.assign.select'))
                ->view('livewire.admin.tutors.partials.select-cell', fn (Placement $p): array => ['placement' => $p]),
            Column::make('student', (string) __('students.list.columns.student'))->sortable('students.last_name_1')->rowHeader()
                ->value(fn (Placement $p): string => $p->student->full_name),
            Column::make('cycle', (string) __('students.list.columns.cycle'))->value(fn (Placement $p): string => $p->cycle->code),
            Column::make('company', (string) __('students.list.columns.company'))->sortable('companies.name')->value(fn (Placement $p): string => $p->company_id === null ? '—' : $p->company->name),
            Column::make('tutor', (string) __('students.list.columns.tutor'))->value(fn (Placement $p): string => $p->tutor !== null ? $p->tutor->name : (string) __('students.list.no_tutor')),
        ];
    }

    protected function caption(): string
    {
        return (string) __('tutors.assign.caption');
    }

    protected function emptyMessage(): string
    {
        return (string) __('tutors.assign.empty');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['year', 'cycle', 'company', 'tutor'], true)) {
            $this->resetPage();
        }
    }

    /** Select every placement on the current page. */
    public function selectPage(): void
    {
        $this->authorizeAccess();
        $ids = $this->applySort($this->query())->paginate($this->safePerPage())->pluck('id')->map(fn ($id): string => (string) $id)->all();
        $this->selected = array_values(array_unique([...$this->selected, ...$ids]));
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    /** @param  Builder<Placement>  $query
     * @return Builder<Placement> */
    private function applySort(Builder $query): Builder
    {
        $sortable = $this->sortableColumns();
        if (isset($sortable[$this->sortBy])) {
            $query->orderBy($sortable[$this->sortBy], $this->sortDirection === 'desc' ? 'desc' : 'asc');
        }

        return $query;
    }

    /** @return Collection<int, Placement> */
    private function selectedPlacements(): Collection
    {
        $ids = array_values(array_filter(array_map('intval', $this->selected)));

        return Placement::visibleTo($this->admin())->whereKey($ids === [] ? [0] : $ids)->with('student')->get();
    }

    /** @return list<int> */
    private function tutorIds(): array
    {
        return User::query()->role(Role::Tutor->value)->where('active', true)->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function prepare(): void
    {
        $this->authorizeAccess();
        $this->validate([
            'selected' => ['required', 'array', 'min:1', 'max:500'],
            'tutorId' => ['required', 'integer', Rule::in($this->tutorIds())],
        ], [], ['selected' => (string) __('tutors.assign.selection'), 'tutorId' => (string) __('tutors.fields.tutor')]);

        $this->dispatch('dialog-open', id: 'confirm-bulk-assign');
    }

    public function assign(BulkAssignTutor $bulk): void
    {
        $this->authorizeAccess();
        $this->validate([
            'selected' => ['required', 'array', 'min:1', 'max:500'],
            'tutorId' => ['required', 'integer', Rule::in($this->tutorIds())],
        ]);

        $tutor = User::query()->findOrFail((int) $this->tutorId);
        $changes = $bulk($this->selectedPlacements(), $tutor, $this->admin());
        $count = count(array_filter($changes, fn ($c) => $c->changed));

        $this->selected = [];
        $this->tutorId = '';
        $this->dispatch('announce', message: trans_choice('tutors.assign.done', $count, ['count' => $count, 'name' => $tutor->name]), level: 'success');
    }

    public function render(): View
    {
        $view = parent::render();

        $loads = app(ComputeTutorWorkload::class)(academicYearId: is_numeric($this->year) ? (int) $this->year : null);
        $tutors = User::query()->role(Role::Tutor->value)->where('active', true)->orderBy('name')->get(['id', 'name']);
        $options = [];
        foreach ($tutors as $t) {
            $options[$t->id] = (string) trans_choice('tutors.workload.option', $loads[$t->id] ?? 0, ['name' => $t->name, 'count' => $loads[$t->id] ?? 0]);
        }

        $selection = $this->selected !== [] ? $this->selectedPlacements() : collect();
        $names = $tutors->pluck('name', 'id');
        $suggestions = [];
        if ($selection->isNotEmpty()) {
            foreach (app(SuggestTutors::class)($selection) as $s) {
                if ($names->has($s['tutor_id'])) {
                    $suggestions[] = $s + ['name' => $names[$s['tutor_id']]];
                }
            }
        }

        return view('livewire.admin.tutors.assign', $view->getData() + [
            'years' => AcademicYear::query()->orderByDesc('start_year')->pluck('code', 'id')->all(),
            'cycles' => Cycle::query()->orderBy('code')->pluck('code', 'id')->all(),
            'tutorFilter' => ['none' => (string) __('students.list.no_tutor')] + $tutors->pluck('name', 'id')->all(),
            'options' => $options,
            'suggestions' => $suggestions,
            'selectedCount' => $selection->count(),
            'tutorName' => $this->tutorId !== '' ? (string) ($names[(int) $this->tutorId] ?? '') : '',
        ])->title((string) __('tutors.assign.title'));
    }
}
