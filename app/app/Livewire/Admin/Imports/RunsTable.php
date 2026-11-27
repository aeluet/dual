<?php

namespace App\Livewire\Admin\Imports;

use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Livewire\Shared\Column;
use App\Livewire\Shared\DataTable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * History of every import (RF-IMP-08): who, when, which file, status and counters.
 *
 * @extends DataTable<ImportRun>
 */
class RunsTable extends DataTable
{
    #[Url(as: 'kind', history: true)]
    public string $kind = '';

    protected function authorizeAccess(): void
    {
        $this->authorize('viewAny', ImportRun::class);
    }

    protected function query(): Builder
    {
        $kind = ImportKind::tryFrom($this->kind);

        return ImportRun::query()
            ->with(['user', 'cycle'])
            ->when($kind !== null, fn (Builder $q) => $q->where('kind', $kind));
    }

    public function updatedKind(): void
    {
        $this->authorizeAccess();
        $this->resetPage();
    }

    protected function defaultSort(): string
    {
        return 'created_at';
    }

    public function mount(): void
    {
        parent::mount();
        if ($this->sortBy === 'created_at' && request()->query('dir') === null) {
            $this->sortDirection = 'desc';
        }
    }

    protected function columns(): array
    {
        return [
            Column::make('created_at', (string) __('imports.history.fields.date'))->sortable()
                ->value(fn (ImportRun $r): string => format_datetime($r->created_at))->rowHeader(),
            Column::make('kind', (string) __('imports.history.fields.kind'))->sortable()
                ->value(fn (ImportRun $r): string => $r->kind->label().($r->cycle ? ' · '.$r->cycle->code : '')),
            Column::make('original_name', (string) __('imports.history.fields.file'))->sortable(),
            Column::make('user', (string) __('imports.history.fields.user'))->value(fn (ImportRun $r): string => (string) $r->user?->name),
            Column::make('status', (string) __('imports.history.fields.status'))
                ->view('livewire.admin.imports.partials.run-status', fn (ImportRun $r): array => ['run' => $r]),
            Column::make('summary', (string) __('imports.history.fields.summary'))
                ->value(fn (ImportRun $r): string => self::counters($r)),
            Column::make('open', (string) __('imports.history.fields.open'))
                ->view('livewire.admin.imports.partials.run-link', fn (ImportRun $r): array => ['run' => $r]),
        ];
    }

    public static function counters(ImportRun $run): string
    {
        $summary = $run->summary ?? [];
        $parts = [];
        $source = $summary['applied'] ?? $summary['actions'] ?? [];
        foreach ($source as $key => $count) {
            if (is_int($count) && $count > 0) {
                $parts[] = __('imports.counters.'.$key).': '.$count;
            }
        }

        return implode(' · ', $parts);
    }

    protected function caption(): string
    {
        return (string) __('imports.history.caption');
    }

    protected function emptyMessage(): string
    {
        return (string) __('imports.history.empty');
    }
}
