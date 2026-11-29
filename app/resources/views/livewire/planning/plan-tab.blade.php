<section aria-labelledby="plan-title-{{ $placement->id }}" data-plan-tab>
    <div class="flex flex-wrap items-center gap-3 mb-2">
        <h2 id="plan-title-{{ $placement->id }}" class="text-xl me-auto">{{ __('plan.tab.title') }}</h2>
        @if ($plan)
            <x-status-chip :status="$plan->status" />
        @endif
    </div>

    @if ($isTutor)
        @if (! $plan)
            <div class="card mb-4" role="status">
                <p class="mb-3">{{ __('plan.tab.tutor_empty') }}</p>
                <a href="{{ route('tutor.plan.edit', $placement) }}" class="btn btn-primary">{{ __('plan.tab.create') }}</a>
            </div>
        @else
            <p class="text-muted mb-3">{{ $plan->isActive() ? __('plan.tab.tutor_active_intro') : __('plan.tab.tutor_draft_intro') }}</p>
            <a href="{{ route('tutor.plan.edit', $placement) }}" class="btn btn-secondary mb-4">{{ $plan->isActive() ? __('plan.tab.edit') : __('plan.tab.continue') }}</a>
        @endif
    @elseif (! $plan)
        <div class="card" role="status"><p>{{ __('plan.tab.student_empty') }}</p></div>
    @else
        <p class="text-muted mb-4">{{ __('plan.tab.student_intro') }}</p>
    @endif

    @if ($plan && ! $matrix?->isEmpty())
        <p class="mb-4">
            <a href="{{ route('plan.matrix.pdf', $placement) }}" class="btn btn-secondary" data-matrix-pdf>
                <x-icon name="document" />{{ __('plan.pdf.download') }}
            </a>
        </p>
    @endif

    @if ($coverage)
        <div class="card mb-4" data-coverage>
            <h3 class="text-lg mb-1">{{ __('plan.coverage.title') }}</h3>
            <p>{{ __('plan.coverage.summary', ['worked' => $coverage->worked, 'total' => $coverage->total, 'percent' => $coverage->percent]) }}</p>
            @if ($warn)
                <div class="alert mt-3" role="note" data-coverage-warning>
                    <p class="font-bold flex items-center gap-2"><x-icon name="exclamation" class="size-5" />{{ __('plan.coverage.warning') }}</p>
                    <ul class="list-disc ps-5 mt-1">
                        @foreach ($missing as $item)
                            <li><span class="font-bold">{{ $item['code'] }}</span> <span lang="eu">{{ $item['text'] }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    @if ($matrix && ! $matrix->isEmpty())
        @include('planning.partials.matrix', ['matrix' => $matrix, 'matrixId' => 'plan-matrix-'.$placement->id])
    @endif
</section>
