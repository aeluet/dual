<div>
    <nav aria-label="{{ __('placement_file.breadcrumb') }}" class="mb-2">
        <a href="{{ route('admin.tutors.index') }}" class="inline-flex items-center gap-1"><x-icon name="arrow-left" class="size-4" />{{ __('tutors.index.title') }}</a>
    </nav>
    <h1 class="text-2xl mb-2">{{ __('tutors.assign.title') }}</h1>
    <p class="mb-6 text-muted">{{ __('tutors.assign.intro') }}</p>

    <section class="card mb-6" aria-labelledby="assign-filters">
        <h2 id="assign-filters" class="text-lg mb-3">{{ __('students.list.filters.title') }}</h2>
        <div class="grid gap-x-4 sm:grid-cols-2 lg:grid-cols-4" role="search">
            <x-placements.select name="year" :label="__('students.list.filters.year')" :options="$years" :placeholder="__('students.list.filters.all')" wire:model.live="year" />
            <x-placements.select name="cycle" :label="__('students.list.filters.cycle')" :options="$cycles" :placeholder="__('students.list.filters.all')" wire:model.live="cycle" />
            <x-form.input name="company" type="search" :label="__('students.list.filters.company')" wire:model.live.debounce.400ms="company" autocomplete="off" />
            <x-placements.select name="tutor" :label="__('students.list.filters.tutor')" :options="$tutorFilter" :placeholder="__('students.list.filters.all')" wire:model.live="tutor" />
        </div>
    </section>

    <section class="card mb-6" aria-labelledby="assign-panel">
        <h2 id="assign-panel" class="text-lg mb-3">{{ __('tutors.assign.panel') }}</h2>
        <p class="font-bold mb-3" role="status" aria-live="polite">{{ trans_choice('tutors.assign.selected', $selectedCount, ['count' => $selectedCount]) }}</p>
        <div class="flex flex-wrap gap-3 mb-4">
            <button type="button" class="btn btn-secondary" wire:click="selectPage">{{ __('tutors.assign.select_page') }}</button>
            @if ($selectedCount > 0)
                <button type="button" class="btn btn-secondary" wire:click="clearSelection">{{ __('tutors.assign.clear_selection') }}</button>
            @endif
        </div>
        <x-form.error-summary />
        <form wire:submit="prepare" novalidate class="max-w-xl">
            <x-placements.select name="tutorId" :label="__('tutors.fields.tutor')" :hint="__('tutors.workload.hint')" :options="$options"
                                 :placeholder="__('tutors.panel.choose')" wire:model.change="tutorId" required />
            @if ($suggestions !== [])
                <div class="mb-4">
                    <p class="font-bold">{{ __('tutors.suggest.title') }}</p>
                    <ul class="flex flex-wrap gap-2 mt-1">
                        @foreach ($suggestions as $s)
                            <li><button type="button" class="btn btn-link" wire:click="$set('tutorId', '{{ $s['tutor_id'] }}')">
                                {{ $s['name'] }} — {{ trans_choice('tutors.suggest.reason_'.$s['reason'], $s['matches'], ['count' => $s['matches']]) }}
                            </button></li>
                        @endforeach
                    </ul>
                    <p class="field-hint">{{ __('tutors.suggest.hint') }}</p>
                </div>
            @endif
            <button type="submit" class="btn btn-primary">{{ __('tutors.assign.submit') }}</button>
        </form>
    </section>

    <x-confirm-dialog id="confirm-bulk-assign" :title="__('tutors.assign.confirm_title')" :confirm-label="__('tutors.assign.submit')" confirm-action="assign">
        <p>{{ trans_choice('tutors.assign.confirm_bulk', $selectedCount, ['count' => $selectedCount, 'tutor' => $tutorName]) }}</p>
        <p class="mt-2">{{ __('tutors.assign.confirm_mail') }}</p>
    </x-confirm-dialog>

    @include('livewire.shared.data-table')
</div>
