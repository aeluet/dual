<?php

namespace App\Livewire\Admin\Imports;

use App\Domain\Catalog\Actions\AddCycleAlias;
use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Imports\Actions\DiscardImport;
use App\Domain\Imports\Actions\ExportImportErrors;
use App\Domain\Imports\Actions\ResolveImportRow;
use App\Domain\Imports\Actions\StartApply;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRowResolution;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Preview\BuildCalendarPreview;
use App\Domain\Imports\Support\ImportPipeline;
use App\Domain\Imports\Support\ImportRows;
use App\Domain\Placements\Models\Placement;
use App\Livewire\Catalog\Concerns\RoutesByRole;
use App\Support\Logging\SecurityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import preview (RF-IMP-02, RF-CAL-03, RF-CAT-02, UX-04/05): summary at the top, filters by row type,
 * per-row decisions (update / discard / link / match by hand / create alias), diff of the changing
 * fields, and an explicit confirmation before applying. Used by the three kinds of import;
 * the IE import is also reachable by tutors for their own cycles (ImportRunPolicy).
 */
#[Layout('components.layouts.app')]
class Preview extends Component
{
    use RoutesByRole;
    use WithPagination;

    /** Filters: an ImportRowAction value, 'decide' (needs a decision) or '' (all). */
    public const FILTERS = ['', 'decide', 'create', 'update', 'unchanged', 'conflict', 'pending_match', 'error', 'deactivate'];

    #[Locked]
    public int $runId;

    #[Url(as: 'filter', history: true)]
    public string $filter = '';

    /** @var array<int|string, int|string|null> row id => chosen placement id (calendar) */
    public array $matchChoice = [];

    /** @var array<int|string, int|string|null> row id => cycle id for a new alias */
    public array $aliasCycle = [];

    public function mount(ImportRun $run): void
    {
        $this->authorize('view', $run);
        $this->runId = $run->id;
        if (! in_array($this->filter, self::FILTERS, true)) {
            $this->filter = '';
        }
    }

    protected function run(): ImportRun
    {
        return ImportRun::query()->with(['user', 'cycle'])->findOrFail($this->runId);
    }

    public function setFilter(string $filter): void
    {
        $this->authorize('view', $this->run());
        $this->filter = in_array($filter, self::FILTERS, true) ? $filter : '';
        $this->resetPage();
    }

    /** Poll while the queue works (wire:poll). */
    public function refreshStatus(): void
    {
        $this->authorize('view', $this->run());
    }

    public function resolve(int $rowId, string $resolution, ResolveImportRow $resolve): void
    {
        $run = $this->run();
        $this->authorize('apply', $run);

        $choice = $resolution === '' ? null : ImportRowResolution::tryFrom($resolution);
        $ok = ($resolution === '' || $choice !== null) && $resolve($this->row($run, $rowId), $choice);

        $this->dispatch('announce',
            message: __($ok ? 'imports.preview.resolved' : 'imports.preview.not_resolved'),
            level: $ok ? 'success' : 'error');
    }

    public function match(int $rowId, ResolveImportRow $resolve): void
    {
        $run = $this->run();
        $this->authorize('apply', $run);

        $placementId = (int) ($this->matchChoice[$rowId] ?? 0);
        $ok = $placementId > 0 && $resolve($this->row($run, $rowId), ImportRowResolution::Match, $placementId);

        if (! $ok) {
            $this->addError('matchChoice.'.$rowId, (string) __('imports.preview.match_required'));

            return;
        }

        $this->resetErrorBag('matchChoice.'.$rowId);
        $this->dispatch('announce', message: __('imports.preview.matched'), level: 'success');
    }

    /** RF-IMP-10: create the missing cycle alias from the preview and re-evaluate the rows. */
    public function createAlias(int $rowId, AddCycleAlias $addAlias, ImportPipeline $pipeline): void
    {
        $run = $this->run();
        $this->authorize('apply', $run);
        $this->authorize('manageAliases', Cycle::class);

        $row = $this->row($run, $rowId);
        $name = (string) ($row->payload['flags']['needs_alias'] ?? '');
        $cycle = Cycle::query()->find((int) ($this->aliasCycle[$rowId] ?? 0));

        if ($name === '' || $cycle === null || $run->status !== ImportRunStatus::Parsed) {
            $this->addError('aliasCycle.'.$rowId, (string) __('imports.preview.alias_cycle_required'));

            return;
        }

        $source = $run->kind === ImportKind::Calendar ? AliasSource::XlsEu : AliasSource::XlsmEs;
        if ($addAlias($cycle, $name, $source) === null) {
            $this->addError('aliasCycle.'.$rowId, (string) __('imports.preview.alias_taken'));

            return;
        }

        $pipeline->refresh($run);
        $this->resetErrorBag();
        $this->aliasCycle = [];
        $this->dispatch('announce', message: __('imports.preview.alias_created', ['name' => $name, 'cycle' => $cycle->code]), level: 'success');
    }

    /** UX-04: validate and open the confirmation dialog. */
    public function confirmApply(): void
    {
        $run = $this->run();
        $this->authorize('apply', $run);

        if ($run->status !== ImportRunStatus::Parsed) {
            return;
        }

        $this->dispatch('dialog-open', id: 'confirm-apply');
    }

    public function apply(StartApply $start): void
    {
        $run = $this->run();
        $this->authorize('apply', $run);

        $ok = $start($run);
        $run->refresh();

        $this->dispatch('announce',
            message: __(match (true) {
                ! $ok => 'imports.preview.not_applied',
                $run->status === ImportRunStatus::Applied => 'imports.preview.applied',
                default => 'imports.preview.applying',
            }),
            level: $ok ? 'success' : 'error');
    }

    public function discard(DiscardImport $discard): void
    {
        $run = $this->run();
        $this->authorize('discard', $run);

        if ($discard($run)) {
            session()->flash('status', 'imports.preview.discarded');
            $this->redirect($this->backUrl($run), navigate: false);
        }
    }

    /** RF-IMP-08: CSV of the rows with errors. */
    public function downloadErrors(ExportImportErrors $export): StreamedResponse
    {
        $run = $this->run();
        $this->authorize('view', $run);

        SecurityLog::event('import_errors_downloaded', ['import_run_id' => $run->id]);
        $csv = $export($run);
        $name = 'errors-'.$run->kind->value.'-'.$run->id.'.csv';

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function backUrl(ImportRun $run): string
    {
        if ($run->kind === ImportKind::Outcomes && $run->cycle_id !== null) {
            return $this->areaRoute('catalog.show', ['cycle' => $run->cycle_id]);
        }

        return route('admin.imports.index');
    }

    private function row(ImportRun $run, int $rowId): ImportRow
    {
        /** @var ImportRow $row */
        $row = $run->rows()->whereKey($rowId)->firstOrFail();
        $row->setRelation('run', $run);

        return $row;
    }

    /**
     * @return Builder<ImportRow>
     */
    private function rowsQuery(ImportRun $run): Builder
    {
        $query = ImportRow::query()->where('import_run_id', $run->id)->orderBy('row_no');

        return match (true) {
            $this->filter === 'decide' => $query->whereIn('action', ImportRows::NEEDS_DECISION)->whereNull('resolution'),
            $this->filter !== '' => $query->where('action', $this->filter),
            default => $query,
        };
    }

    public function render(): View
    {
        $run = $this->run();
        $this->authorize('view', $run);

        $rows = $this->rowsQuery($run)->paginate(25);
        $summary = $run->summary ?? [];
        $decisions = $summary['decisions'] ?? [];

        // Manual matching (calendar): options per pending row, always through visibleTo (RF-ROL-01).
        $options = [];
        foreach ($rows as $row) {
            if ($row->action === ImportRowAction::PendingMatch) {
                $options[$row->id] = BuildCalendarPreview::optionsQuery($row->payload)
                    ->visibleTo($this->currentUser())
                    ->limit(200)->get()
                    ->mapWithKeys(fn (Placement $p): array => [$p->id => $p->student->full_name.' · '.($p->company_id !== null ? $p->company->name : '—')])
                    ->all();
            }
        }

        $canAlias = $run->kind !== ImportKind::Outcomes && $this->currentUser()->can('manageAliases', Cycle::class);

        return view('livewire.admin.imports.preview', [
            'run' => $run,
            'rows' => $rows,
            'summary' => $summary,
            'actions' => $summary['actions'] ?? [],
            'toApply' => (int) ($decisions[ImportRows::APPLY] ?? 0),
            'notApplied' => (int) ($decisions[ImportRows::DISCARD] ?? 0) + (int) ($decisions[ImportRows::FAIL] ?? 0),
            'unchanged' => (int) ($decisions[ImportRows::NOOP] ?? 0),
            'options' => $options,
            'cycles' => $canAlias ? Cycle::query()->orderBy('code')->get(['id', 'code', 'name_eu']) : collect(),
            'canApply' => $this->currentUser()->can('apply', $run),
            'working' => in_array($run->status, [ImportRunStatus::Uploaded, ImportRunStatus::Parsing, ImportRunStatus::Applying], true),
            'backUrl' => $this->backUrl($run),
            'filters' => self::FILTERS,
        ])->title((string) __('imports.preview.title', ['kind' => $run->kind->label()]).' · '.Str::limit($run->original_name, 40));
    }
}
