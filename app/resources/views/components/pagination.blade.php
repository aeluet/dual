{{-- Accessible pagination for Livewire paginators: $rows->links('components.pagination') --}}
@if ($paginator->hasPages())
    <nav aria-label="{{ __('ui.pagination.label') }}" class="flex flex-wrap items-center justify-between gap-3 mt-4">
        <p class="text-sm text-muted">
            {{ __('ui.pagination.summary', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
        </p>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary" aria-disabled="true"><x-icon name="arrow-left" />{{ __('ui.pagination.previous') }}</span>
            @else
                <button type="button" class="btn btn-secondary" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled">
                    <x-icon name="arrow-left" />{{ __('ui.pagination.previous') }}
                </button>
            @endif
            <span class="text-sm" aria-current="page">{{ __('ui.pagination.page', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
            @if ($paginator->hasMorePages())
                <button type="button" class="btn btn-secondary" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled">
                    {{ __('ui.pagination.next') }}<x-icon name="arrow-right" />
                </button>
            @else
                <span class="btn btn-secondary" aria-disabled="true">{{ __('ui.pagination.next') }}<x-icon name="arrow-right" /></span>
            @endif
        </div>
    </nav>
@endif
