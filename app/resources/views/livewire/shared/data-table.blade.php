{{-- Shared DataTable view (App\Livewire\Shared\DataTable). --}}
<div>
    @if ($rows->isEmpty())
        <div class="card" role="status">
            <p>{{ $empty }}</p>
        </div>
    @else
        {{-- Desktop: semantic table (UX-08) --}}
        <div class="hidden md:block overflow-x-auto">
            <table id="{{ $tableId }}" class="w-full text-left border-collapse">
                <caption class="text-left font-bold text-brand-navy mb-2">{{ $caption }}</caption>
                <thead>
                    <tr class="border-b-2 border-brand-navy">
                        @foreach ($columns as $column)
                            <th scope="col" class="py-2 px-3 align-bottom" @if ($this->ariaSort($column)) aria-sort="{{ $this->ariaSort($column) }}" @endif>
                                @if ($column->sortColumn)
                                    <button type="button" wire:click="sort('{{ $column->key }}')" class="inline-flex items-center gap-1 font-bold min-h-11 text-ink">
                                        {{ $column->label }}
                                        @if ($this->ariaSort($column) === 'ascending')
                                            <x-icon name="chevron-up" class="size-4" />
                                        @elseif ($this->ariaSort($column) === 'descending')
                                            <x-icon name="chevron-down" class="size-4" />
                                        @else
                                            <x-icon name="chevron-up-down" class="size-4 text-muted" />
                                        @endif
                                        <span class="sr-only">{{ __('ui.table.sort_by', ['column' => $column->label]) }}</span>
                                    </button>
                                @else
                                    {{ $column->label }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b border-line" wire:key="row-{{ $row->getKey() }}">
                            @foreach ($columns as $column)
                                @if ($column->isRowHeader)
                                    <th scope="row" class="py-2 px-3 font-bold" @if ($column->lang) lang="{{ $column->lang }}" @endif>
                                        @if ($column->view) @include($column->view, ($column->viewData)($row)) @else {{ $column->display($row) }} @endif
                                    </th>
                                @else
                                    <td class="py-2 px-3" @if ($column->lang) lang="{{ $column->lang }}" @endif>
                                        @if ($column->view) @include($column->view, ($column->viewData)($row)) @else {{ $column->display($row) }} @endif
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: one card per row (UX-07, SC 1.4.10) --}}
        <ul class="md:hidden flex flex-col gap-3" aria-label="{{ $caption }}">
            @foreach ($rows as $row)
                <li class="card" wire:key="card-{{ $row->getKey() }}">
                    <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                        @foreach ($columns as $column)
                            <dt class="font-bold text-sm text-muted">{{ $column->label }}</dt>
                            <dd @if ($column->lang) lang="{{ $column->lang }}" @endif>
                                @if ($column->view) @include($column->view, ($column->viewData)($row)) @else {{ $column->display($row) }} @endif
                            </dd>
                        @endforeach
                    </dl>
                </li>
            @endforeach
        </ul>

        {{ $rows->links('components.pagination') }}
    @endif
</div>
