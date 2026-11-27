<?php

namespace App\Livewire\Shared;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Accessible server-side table (UX-08): <table> with caption, <th scope>, aria-sort,
 * whitelisted sorting (SEC-13), server pagination and cards on mobile.
 *
 * Subclass contract:
 *   - authorizeAccess(): call $this->authorize(...). Runs on mount AND on every render (RF-ROL-02).
 *   - query(): an Eloquent builder already scoped (e.g. Placement::visibleTo($user)) with eager loading (RNF-06).
 *   - columns(): list<Column>.
 *   - caption(), emptyMessage(): translated strings.
 * Filters: add public properties with #[Url] in the subclass and apply them in query().
 *
 * @template TModel of Model
 */
abstract class DataTable extends Component
{
    use WithPagination;

    #[Url(as: 'sort', history: true)]
    public string $sortBy = '';

    #[Url(as: 'dir', history: true)]
    public string $sortDirection = 'asc';

    public int $perPage = 25;

    /** B2: page sizes a client may ask for; anything else falls back to 25. */
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    abstract protected function authorizeAccess(): void;

    /** @return Builder<TModel> */
    abstract protected function query(): Builder;

    /** @return list<Column> */
    abstract protected function columns(): array;

    abstract protected function caption(): string;

    protected function emptyMessage(): string
    {
        return (string) __('ui.table.empty');
    }

    protected function defaultSort(): string
    {
        return '';
    }

    public function mount(): void
    {
        $this->authorizeAccess();

        if ($this->sortBy === '') {
            $this->sortBy = $this->defaultSort();
        }
    }

    public function sort(string $key): void
    {
        $this->authorizeAccess();

        if (! array_key_exists($key, $this->sortableColumns())) {
            return; // not whitelisted: ignore (SEC-13)
        }

        $this->sortDirection = $this->sortBy === $key && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $key;
        $this->resetPage();
    }

    /** @return array<string, string> column key => SQL column */
    protected function sortableColumns(): array
    {
        $sortable = [];
        foreach ($this->columns() as $column) {
            if ($column->sortColumn !== null) {
                $sortable[$column->key] = $column->sortColumn;
            }
        }

        return $sortable;
    }

    protected function ariaSort(Column $column): ?string
    {
        if ($column->sortColumn === null) {
            return null;
        }

        if ($this->sortBy !== $column->key) {
            return 'none';
        }

        return $this->sortDirection === 'desc' ? 'descending' : 'ascending';
    }

    public function updatedPerPage(): void
    {
        $this->perPage = $this->safePerPage();
        $this->resetPage();
    }

    protected function safePerPage(): int
    {
        return in_array($this->perPage, static::PER_PAGE_OPTIONS, true) ? $this->perPage : 25;
    }

    public function render(): View
    {
        $this->authorizeAccess();

        $query = $this->query();
        $sortable = $this->sortableColumns();
        $direction = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if (isset($sortable[$this->sortBy])) {
            $query->orderBy($sortable[$this->sortBy], $direction);
        }

        return view('livewire.shared.data-table', [
            'rows' => $query->paginate($this->safePerPage()),
            'columns' => $this->columns(),
            'caption' => $this->caption(),
            'empty' => $this->emptyMessage(),
            'tableId' => 'dt-'.$this->getId(),
        ]);
    }
}
