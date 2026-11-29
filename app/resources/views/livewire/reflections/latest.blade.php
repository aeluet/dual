<div>
    @if ($enabled)
        <aside class="card mb-4 border-s-4 border-brand-navy" aria-labelledby="latest-reflection-{{ $placementId }}" data-block="latest-reflection">
            <h4 id="latest-reflection-{{ $placementId }}" class="font-bold mb-1">
                {{ $reflection ? __('reflections.latest.title', ['month' => $reflection->monthLabel()]) : __('reflections.latest.title_empty') }}
            </h4>
            @if ($reflection)
                <p class="field-hint mb-2">{{ __('reflections.form.submitted_on', ['date' => format_datetime($reflection->submitted_at)]) }}</p>
                @include('livewire.reflections.partials.answers', ['reflection' => $reflection])
            @else
                <p role="status">{{ __('reflections.latest.empty') }}</p>
            @endif
        </aside>
    @endif
</div>
