<div>
    <div class="flex flex-wrap items-center gap-3 mb-6">
        <h1 class="text-2xl me-auto">{{ __('students.list.title') }}</h1>
        @can('create', \App\Domain\Placements\Models\Placement::class)
            <button type="button" class="btn btn-secondary" wire:click="export">
                <x-icon name="document" />{{ __('students.list.export') }}
            </button>
            <a href="{{ route('admin.placements.create') }}" class="btn btn-primary"><x-icon name="users" />{{ __('students.list.create') }}</a>
        @endcan
    </div>

    <section class="card mb-6" aria-labelledby="filters-title">
        <h2 id="filters-title" class="text-lg mb-3">{{ __('students.list.filters.title') }}</h2>
        <form wire:submit="$refresh" class="grid gap-x-4 sm:grid-cols-2 lg:grid-cols-4" role="search">
            <x-form.input name="search" type="search" :label="__('students.list.filters.search')"
                          :hint="$isAdmin ? __('students.list.filters.search_hint_admin') : __('students.list.filters.search_hint')"
                          wire:model.live.debounce.400ms="search" autocomplete="off" />
            <x-placements.select name="year" :label="__('students.list.filters.year')" :options="$years" :placeholder="__('students.list.filters.all')" wire:model.live="year" />
            <x-placements.select name="cycle" :label="__('students.list.filters.cycle')" :options="$cycles" :placeholder="__('students.list.filters.all')" wire:model.live="cycle" />
            <x-placements.select name="modality" :label="__('students.list.filters.modality')" :options="\App\Domain\Placements\Enums\Modality::options()" :placeholder="__('students.list.filters.all')" wire:model.live="modality" />
            <x-form.input name="company" type="search" :label="__('students.list.filters.company')" wire:model.live.debounce.400ms="company" autocomplete="off" />
            <x-placements.select name="status" :label="__('students.list.filters.status')" :options="\App\Domain\Placements\Enums\PlacementStatus::options()" :placeholder="__('students.list.filters.all')" wire:model.live="status" />
            <x-placements.select name="contract" :label="__('students.list.filters.contract')" :options="\App\Domain\Placements\Enums\ContractType::options()" :placeholder="__('students.list.filters.all')" wire:model.live="contract" />
            @if ($isAdmin)
                <x-placements.select name="tutor" :label="__('students.list.filters.tutor')"
                                     :options="['none' => __('students.list.no_tutor')] + $tutors" :placeholder="__('students.list.filters.all')" wire:model.live="tutor" />
            @endif
            <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap gap-3">
                <button type="button" class="btn btn-secondary" wire:click="clearFilters">{{ __('students.list.filters.clear') }}</button>
            </div>
        </form>
    </section>

    <p class="sr-only" role="status" aria-live="polite">{{ trans_choice('students.list.results', $rows->total(), ['count' => $rows->total()]) }}</p>

    @include('livewire.shared.data-table')
</div>
