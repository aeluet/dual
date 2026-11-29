<div>
    <h1 class="text-2xl mb-2">{{ __('reflections.index.title') }}</h1>
    <p class="mb-6">{{ __('reflections.index.intro') }}</p>

    <div class="flex flex-col gap-10">
        @forelse ($placements as $placement)
            <div wire:key="st-reflections-{{ $placement->id }}">
                @if ($placements->count() > 1)
                    <p class="eyebrow mb-2">{{ $placement->academicYear->code }} · {{ $placement->company->name ?? '—' }}</p>
                @endif
                <livewire:reflections.panel :placement="$placement" :key="'st-refl-panel-'.$placement->id" />
            </div>
        @empty
            <div class="card" role="status"><p>{{ __('reflections.index.empty') }}</p></div>
        @endforelse
    </div>
</div>
