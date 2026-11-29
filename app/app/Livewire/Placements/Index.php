<?php

namespace App\Livewire\Placements;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Exports\Actions\AuditExport;
use App\Domain\Exports\Actions\RequestExport;
use App\Domain\Exports\Enums\ExportKind;
use App\Domain\Exports\Models\DataExport;
use App\Domain\Exports\Support\ExportFactory;
use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Enums\ContractType;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Exports\PlacementsExport;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Support\PlacementFilters;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\NextTaskResolver;
use App\Domain\Tasks\Support\NextTask;
use App\Livewire\Shared\Column;
use App\Livewire\Shared\DataTable;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * "Mis alumnos" (RF-LST-01…04): admin sees every placement, a tutor only theirs
 * (Placement::visibleTo). Server pagination, whitelisted sort, filters in the URL, eager
 * loading (RNF-06). Search by exact DNI only for the admin, through the blind index.
 *
 * @extends DataTable<Placement>
 */
#[Layout('components.layouts.app')]
class Index extends DataTable
{
    #[Url(as: 'year', history: true)]
    public string $year = '';

    #[Url(as: 'cycle', history: true)]
    public string $cycle = '';

    #[Url(as: 'modality', history: true)]
    public string $modality = '';

    #[Url(as: 'company', history: true)]
    public string $company = '';

    #[Url(as: 'tutor', history: true)]
    public string $tutor = '';

    #[Url(as: 'status', history: true)]
    public string $status = '';

    #[Url(as: 'contract', history: true)]
    public string $contract = '';

    /** Never put in the URL: it may hold a DNI. */
    public string $search = '';

    /** @var array<int, Task>|null next pending task of each placement of the current page (NextTaskResolver) */
    private ?array $nextTasks = null;

    public function mount(): void
    {
        parent::mount();

        if ($this->year === '') {
            $this->year = (string) (AcademicYear::query()->current()->value('id') ?? '');
        }
    }

    protected function authorizeAccess(): void
    {
        $this->authorize('viewAny', Placement::class);
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    protected function filters(): PlacementFilters
    {
        $user = $this->user();

        return PlacementFilters::fromArray($this->exportFilters(), allowDniSearch: $user->can('searchByDni', Student::class));
    }

    protected function query(): Builder
    {
        return $this->filters()
            ->apply(Placement::visibleTo($this->user()))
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
        $columns = [
            Column::make('student', (string) __('students.list.columns.student'))
                ->sortable('students.last_name_1')
                ->rowHeader()
                ->view('livewire.placements.partials.student-link', fn (Placement $p): array => ['placement' => $p]),
            Column::make('cycle', (string) __('students.list.columns.cycle'))->value(fn (Placement $p): string => $p->cycle->code),
            Column::make('company', (string) __('students.list.columns.company'))->sortable('companies.name')->value(fn (Placement $p): string => $p->company_id === null ? '—' : $p->company->name),
            Column::make('modality', (string) __('students.list.columns.modality'))->sortable('placements.modality')->value(fn (Placement $p): string => $p->modality->label()),
            Column::make('status', (string) __('students.list.columns.status'))
                ->sortable('placements.status')
                ->view('partials.table.status-chip', fn (Placement $p): array => ['status' => $p->status]),
            Column::make('next_task', (string) __('students.list.columns.next_task'))
                ->view('tasks.partials.next-task', fn (Placement $p): array => ['next' => $this->nextTaskFor($p)]),
        ];

        if ($this->user()->isAdmin()) {
            $columns[] = Column::make('tutor', (string) __('students.list.columns.tutor'))
                ->value(fn (Placement $p): string => $p->tutor !== null ? $p->tutor->name : (string) __('students.list.no_tutor'));
        }

        return $columns;
    }

    private function nextTaskFor(Placement $placement): ?NextTask
    {
        $task = $this->nextTasks[$placement->id] ?? null;

        return $task === null ? null : NextTask::fromTask($task);
    }

    protected function caption(): string
    {
        return (string) __('students.list.caption');
    }

    protected function emptyMessage(): string
    {
        if (! $this->onlyYearFilter()) {
            return (string) __('students.list.empty_filtered');
        }

        return (string) ($this->user()->isAdmin() ? __('students.list.empty_admin') : __('students.list.empty_tutor'));
    }

    private function onlyYearFilter(): bool
    {
        return $this->cycle === '' && $this->modality === '' && $this->company === '' && $this->tutor === ''
            && $this->status === '' && $this->contract === '' && $this->search === '';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['year', 'cycle', 'modality', 'company', 'tutor', 'status', 'contract', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->authorizeAccess();
        $this->reset(['cycle', 'modality', 'company', 'tutor', 'status', 'contract', 'search']);
        $this->resetPage();
    }

    /**
     * RF-LST-03: Excel of the filtered view, admin only. E16 (ADR-0021): a small list is
     * downloaded at once; a large one is generated in the queue and announced by e-mail
     * (Exportaciones). Both are audited.
     */
    public function export(): ?BinaryFileResponse
    {
        $this->authorize('create', Placement::class);
        $this->authorize('create', DataExport::class);
        $user = $this->user();
        $filters = $this->exportFilters();
        SecurityLog::event('placements_exported', ['filtered' => ! $this->filters()->isEmpty()]);

        $count = app(ExportFactory::class)->countPlacements($user, $filters);
        if ($count > (int) config('dual.exports.sync_max_rows', 500)) {
            app(RequestExport::class)($user, ExportKind::Placements, $filters);
            $this->dispatch('announce', message: __('exports.queued_list', ['count' => $count]), level: 'info');

            return null;
        }

        app(AuditExport::class)('export_downloaded', $user, ExportKind::Placements, $filters, rows: $count);

        return Excel::download(new PlacementsExport($user, $this->filters()), ExportKind::Placements->fileName(now()->format('Ymd-His')));
    }

    /** @return array<string, string|null> the raw filters, re-validated by PlacementFilters in the job */
    private function exportFilters(): array
    {
        $user = $this->user();

        return [
            'year' => $this->year,
            'cycle' => $this->cycle,
            'modality' => in_array($this->modality, Modality::values(), true) ? $this->modality : null,
            'company' => $this->company,
            'tutor' => $user->isAdmin() ? $this->tutor : null,
            'status' => in_array($this->status, PlacementStatus::values(), true) ? $this->status : null,
            'contract' => in_array($this->contract, ContractType::values(), true) ? $this->contract : null,
            'search' => $this->search,
        ];
    }

    public function render(): View
    {
        $view = parent::render();
        $data = $view->getData();

        // Cell closures run while the view renders, so they already see the resolved labels.
        $this->nextTasks = app(NextTaskResolver::class)->forPlacements($data['rows']->items());

        return view('livewire.placements.index', $data + [
            'isAdmin' => $this->user()->isAdmin(),
            'years' => AcademicYear::query()->orderByDesc('start_year')->pluck('code', 'id')->all(),
            'cycles' => Cycle::query()->orderBy('code')->pluck('code', 'id')->all(),
            'tutors' => $this->user()->isAdmin()
                ? User::query()->role(Role::Tutor->value)->orderBy('name')->pluck('name', 'id')->all()
                : [],
        ])->title((string) __('students.list.title'));
    }
}
