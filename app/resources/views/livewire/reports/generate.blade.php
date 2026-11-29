<section class="card mb-6 min-w-0" aria-labelledby="report-title-{{ $placementId }}" data-report>
    <h2 id="report-title-{{ $placementId }}" class="text-lg mb-1">{{ __('reports.generate.title') }}</h2>
    <p class="field-hint mb-3">{{ __('reports.generate.intro') }}</p>
    <form wire:submit="generate" class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
        @if ($canIncludeReflections)
            <div class="flex items-center gap-2 min-h-11">
                <input type="checkbox" id="f-report-reflections-{{ $placementId }}" wire:model="include_reflections" class="size-5 accent-brand-navy"
                       aria-describedby="f-report-reflections-{{ $placementId }}-hint">
                <label for="f-report-reflections-{{ $placementId }}">{{ __('reports.generate.include_reflections') }}</label>
            </div>
            <span id="f-report-reflections-{{ $placementId }}-hint" class="sr-only">{{ __('reports.generate.reflections_hint') }}</span>
        @endif
        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled"><x-icon name="document" />{{ __('reports.generate.button') }}</button>
    </form>
</section>
