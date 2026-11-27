@php
    use App\Domain\Imports\Enums\ImportKind;
    use App\Domain\Imports\Enums\ImportRunStatus;
    $kind = $run->kind;
    $parsed = $run->status === ImportRunStatus::Parsed;
    $editable = $parsed && $canApply;
@endphp
<div @if ($working) wire:poll.2s="refreshStatus" @endif>
    <p class="mb-2"><a href="{{ $backUrl }}" class="inline-flex items-center gap-1 min-h-11"><x-icon name="arrow-left" class="size-4" />{{ __('imports.preview.back') }}</a></p>

    <header class="mb-6">
        <p class="eyebrow">{{ $kind->label() }}@if ($run->cycle) · {{ $run->cycle->code }}@endif</p>
        <h1 class="text-2xl mb-2">{{ __('imports.preview.heading', ['file' => $run->original_name]) }}</h1>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            @include('livewire.admin.imports.partials.run-status', ['run' => $run])
            <span>{{ __('imports.preview.uploaded_by', ['user' => $run->user?->name ?? '—', 'date' => format_datetime($run->created_at)]) }}</span>
            @if ($run->applied_at)<span>{{ __('imports.preview.applied_at', ['date' => format_datetime($run->applied_at)]) }}</span>@endif
        </div>
    </header>

    {{-- Status of the queue (UX-09) --}}
    @if ($working)
        <div class="alert mb-6" role="status">
            <p class="flex items-center gap-2"><x-icon name="clock" />{{ __('imports.preview.working.'.$run->status->value) }}</p>
        </div>
    @endif

    @if ($run->status === ImportRunStatus::Failed)
        <div class="alert alert-error mb-6" role="alert">
            <p class="font-bold">{{ __('imports.preview.failed') }}</p>
            <p>{{ __((string) $run->failure, array_map('strval', $summary['rejected'] ?? [])) }}</p>
            <p class="mt-2">{{ __('imports.preview.failed_help') }}</p>
        </div>
    @elseif ($run->failure)
        <div class="alert alert-error mb-6" role="alert"><p>{{ __((string) $run->failure) }}</p></div>
    @endif

    @if ($run->status === ImportRunStatus::Discarded)
        <div class="alert mb-6" role="status"><p>{{ __('imports.preview.was_discarded') }}</p></div>
    @endif

    @if (! empty($actions))
        {{-- Summary first (UX-05) --}}
        <section aria-labelledby="summary-title" class="mb-6">
            <h2 id="summary-title" class="text-lg mb-3">{{ __('imports.preview.summary') }}</h2>
            <ul class="flex flex-wrap gap-3">
                @foreach (['create', 'update', 'unchanged', 'conflict', 'pending_match', 'deactivate', 'error'] as $a)
                    @if (($actions[$a] ?? 0) > 0)
                        <li class="card py-3 px-4 flex items-center gap-2">
                            @include('livewire.admin.imports.partials.row-action', ['action' => \App\Domain\Imports\Enums\ImportRowAction::from($a)])
                            <span class="text-xl font-bold">{{ $actions[$a] }}</span>
                        </li>
                    @endif
                @endforeach
            </ul>
            <p class="mt-3 text-sm">
                {{ trans_choice('imports.preview.total_rows', (int) ($summary['total'] ?? 0), ['count' => (int) ($summary['total'] ?? 0)]) }}
                @if (($summary['warnings'] ?? 0) > 0) · {{ trans_choice('imports.preview.warnings', (int) $summary['warnings'], ['count' => (int) $summary['warnings']]) }}@endif
                @if (($summary['unresolved'] ?? 0) > 0) · <strong>{{ trans_choice('imports.preview.unresolved', (int) $summary['unresolved'], ['count' => (int) $summary['unresolved']]) }}</strong>@endif
            </p>

            @if ($kind === ImportKind::Calendar)
                <div class="alert mt-4">
                    <p>{{ __('import_calendar.preview.c17') }}</p>
                    <p class="text-sm mt-1">{{ __('import_calendar.preview.facts', ['year' => $summary['year'] ?? '—', 'blocks' => count($summary['blocks'] ?? []), 'empty' => collect($summary['blocks'] ?? [])->where('periods', 0)->count(), 'periods' => (int) ($summary['periods'] ?? 0)]) }}</p>
                </div>
            @elseif ($kind === ImportKind::Outcomes)
                <p class="text-sm mt-2">{{ __('catalog.import.facts', ['modules' => (int) ($summary['modules'] ?? 0), 'outcomes' => (int) ($summary['outcomes'] ?? 0)]) }}</p>
            @elseif ($kind === ImportKind::Placements)
                <p class="text-sm mt-2">{{ __('import_placements.preview.protected') }}</p>
            @endif

            @if (isset($summary['applied']))
                <p class="mt-3"><strong>{{ __('imports.preview.result') }}</strong> {{ \App\Livewire\Admin\Imports\RunsTable::counters($run) }}</p>
            @endif
        </section>

        {{-- Filters by row type (UX-05) --}}
        <nav aria-label="{{ __('imports.preview.filters') }}" class="mb-4">
            <ul class="flex flex-wrap gap-2">
                @foreach ($filters as $f)
                    @php $count = $f === '' ? ($summary['total'] ?? 0) : ($f === 'decide' ? ($summary['unresolved'] ?? 0) : ($actions[$f] ?? 0)); @endphp
                    @if ($f === '' || $count > 0)
                        <li>
                            <button type="button" wire:click="setFilter('{{ $f }}')" aria-pressed="{{ $filter === $f ? 'true' : 'false' }}"
                                    @class(['btn', 'btn-primary' => $filter === $f, 'btn-secondary' => $filter !== $f])>
                                {{ __('imports.preview.filter.'.($f === '' ? 'all' : $f)) }} ({{ $count }})
                            </button>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        {{-- Rows --}}
        @if ($rows->isEmpty())
            <div class="card" role="status"><p>{{ __('imports.preview.no_rows') }}</p></div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <caption class="text-left font-bold text-brand-navy mb-2">{{ __('imports.preview.caption') }}</caption>
                    <thead class="sr-only md:not-sr-only">
                        <tr class="border-b-2 border-brand-navy">
                            <th scope="col" class="py-2 px-3">{{ __('imports.preview.col.row') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('imports.preview.col.item') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('imports.preview.col.action') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('imports.preview.col.details') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('imports.preview.col.decision') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-line block md:table-row py-3 md:py-0" wire:key="import-row-{{ $row->id }}">
                                <td class="py-1 md:py-2 px-3 align-top block md:table-cell">
                                    <span class="md:hidden font-bold">{{ __('imports.preview.col.row') }}: </span>{{ $row->row_no >= \App\Domain\Imports\Preview\BuildOutcomesPreview::GENERATED_OFFSET ? '—' : $row->row_no }}
                                </td>
                                <th scope="row" class="py-1 md:py-2 px-3 align-top block md:table-cell font-bold">
                                    @include('livewire.admin.imports.partials.row-item', ['row' => $row, 'kind' => $kind])
                                </th>
                                <td class="py-1 md:py-2 px-3 align-top block md:table-cell">
                                    @include('livewire.admin.imports.partials.row-action', ['action' => $row->action])
                                    @if ($row->status !== \App\Domain\Imports\Enums\ImportRowStatus::Pending)
                                        <span class="block text-sm mt-1">{{ $row->status->label() }}@if ($row->resolution) · {{ $row->resolution->label() }}@endif</span>
                                    @endif
                                </td>
                                <td class="py-1 md:py-2 px-3 align-top block md:table-cell">
                                    @include('livewire.admin.imports.partials.row-details', ['row' => $row, 'kind' => $kind])
                                </td>
                                <td class="py-1 md:py-2 px-3 align-top block md:table-cell">
                                    @if ($editable)
                                        @include('livewire.admin.imports.partials.row-decision', ['row' => $row, 'options' => $options[$row->id] ?? [], 'cycles' => $cycles])
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $rows->links('components.pagination') }}
        @endif

        {{-- Actions --}}
        <div class="flex flex-wrap gap-3 mt-6">
            @if ($editable)
                <button type="button" class="btn btn-primary" wire:click="confirmApply" @disabled($toApply === 0)>
                    <x-icon name="check-circle" />{{ __('imports.preview.apply') }}
                </button>
            @endif
            @if (($actions['error'] ?? 0) > 0)
                <button type="button" class="btn btn-secondary" wire:click="downloadErrors">
                    <x-icon name="document" />{{ __('imports.preview.download_errors') }}
                </button>
            @endif
            @if ($editable)
                <button type="button" class="btn btn-secondary" data-dialog-open="confirm-discard">
                    <x-icon name="x-circle" />{{ __('imports.preview.discard') }}
                </button>
            @endif
        </div>
        @if ($editable && $toApply === 0)
            <p class="field-hint mt-2">{{ __('imports.preview.nothing_to_apply') }}</p>
        @endif
    @endif

    @if ($editable)
        {{-- UX-04: what will happen and to whom --}}
        <x-confirm-dialog id="confirm-apply" :title="__('imports.preview.confirm_title')" :confirm-label="__('imports.preview.apply')" confirm-action="apply">
            <p>{{ __('imports.preview.confirm_body.'.$kind->value, ['count' => $toApply]) }}</p>
            <ul class="list-disc ms-6 mt-2">
                <li>{{ trans_choice('imports.preview.confirm_apply', $toApply, ['count' => $toApply]) }}</li>
                @if ($unchanged > 0)<li>{{ trans_choice('imports.preview.confirm_unchanged', $unchanged, ['count' => $unchanged]) }}</li>@endif
                @if ($notApplied > 0)<li>{{ trans_choice('imports.preview.confirm_skipped', $notApplied, ['count' => $notApplied]) }}</li>@endif
            </ul>
            <p class="mt-2">{{ __('imports.preview.confirm_protected.'.$kind->value) }}</p>
        </x-confirm-dialog>
        <x-confirm-dialog id="confirm-discard" :title="__('imports.preview.discard_title')" :confirm-label="__('imports.preview.discard')" confirm-action="discard" danger>
            <p>{{ __('imports.preview.discard_body') }}</p>
        </x-confirm-dialog>
    @endif
</div>
