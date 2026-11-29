<div>
    @if ($enabled)
        <section aria-labelledby="st-reflection-{{ $placementId }}" data-block="reflection-of-the-month">
            <h2 id="st-reflection-{{ $placementId }}" class="text-xl mb-3">{{ __('reflections.home.title') }}</h2>
            <div class="card">
                @if ($month === null)
                    <p role="status">{{ __('reflections.home.none') }}</p>
                @else
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <p class="font-bold me-auto">{{ $monthLabel }}</p>
                        <x-status-chip :status="$state" />
                        @if ($deadlineState)
                            <x-status-chip :status="$deadlineState" />
                        @endif
                    </div>
                    <p class="mb-3">
                        {{ $reflection?->isSubmitted() ? __('reflections.home.submitted') : __('reflections.form.deadline', ['date' => format_date($deadline)]) }}
                    </p>
                    @if ($editable)
                        <a href="{{ route('student.reflections.edit', ['placement' => $placementId, 'month' => $month]) }}" class="btn {{ $reflection?->isSubmitted() ? 'btn-secondary' : 'btn-primary' }}">
                            {{ $reflection?->isSubmitted() ? __('reflections.panel.view') : ($reflection ? __('reflections.panel.continue') : __('reflections.panel.write')) }}<span class="sr-only"> {{ $monthLabel }}</span>
                        </a>
                    @endif
                @endif
                <p class="mt-3"><a href="{{ route('student.reflections.index') }}" class="inline-flex items-center gap-1">{{ __('reflections.home.all') }}<x-icon name="arrow-right" class="size-4" /></a></p>
            </div>
        </section>
    @endif
</div>
