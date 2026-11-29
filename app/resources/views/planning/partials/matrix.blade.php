{{--
    Planning matrix (RF-PLA-04, UX-06, UX-08). Input: $matrix (App\Domain\Planning\Support\PlanMatrix),
    $matrixId. Rows = module / IE / activity (<th scope="row">), columns = months (<th scope="col">).
    Degree cell = number + colour (+ text for screen readers); planned month = icon + text.
    The table scrolls inside its own focusable region, never the page (SC 1.4.10).
--}}
@php $columns = count($matrix->months) + 1; @endphp
<div class="matrix-wrap" role="region" aria-labelledby="{{ $matrixId }}-caption" tabindex="0" data-plan-matrix>
    <table class="matrix">
        <caption id="{{ $matrixId }}-caption" class="text-start text-lg font-bold mb-2">{{ __('plan.matrix.caption') }}</caption>
        <thead>
            <tr>
                <th scope="col" class="matrix-corner">{{ __('plan.matrix.rows') }}</th>
                @foreach ($matrix->months as $month)
                    <th scope="col" class="matrix-month"><abbr title="{{ $month->longLabel() }}">{{ $month->label() }}</abbr></th>
                @endforeach
            </tr>
        </thead>
        @foreach ($matrix->modules as $module)
            <tbody>
                <tr class="matrix-module">
                    <th scope="rowgroup" colspan="{{ $columns }}">
                        <span class="sr-only">{{ __('plan.matrix.module') }}</span>
                        {{ $module->number }} · <span lang="eu">{{ $module->name }}</span>
                    </th>
                </tr>
                @foreach ($module->outcomes as $outcome)
                    <tr class="matrix-outcome">
                        <th scope="row">
                            <span class="font-bold">{{ __('plan.outcome_code', ['module' => $module->number, 'number' => $outcome->number]) }}</span>
                            <span lang="eu">{{ $outcome->text }}</span>
                        </th>
                        @foreach ($matrix->months as $month)
                            @php $degree = $outcome->degrees[$month->key] ?? null; @endphp
                            <td class="matrix-cell">
                                @if ($degree !== null)
                                    <span class="degree degree-{{ \App\Domain\Planning\Support\PlanMatrix::degreeVariant($degree)->value }}">
                                        <span class="sr-only">{{ __('plan.matrix.degree_sr') }}</span>{{ $degree }}
                                    </span>
                                @else
                                    <span aria-hidden="true" class="text-muted">·</span><span class="sr-only">{{ __('plan.matrix.not_graded') }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    @foreach ($outcome->activities as $activity)
                        <tr class="matrix-activity">
                            <th scope="row"><span class="sr-only">{{ __('plan.matrix.activity') }}: </span>{{ $activity->description }}</th>
                            @foreach ($matrix->months as $month)
                                <td class="matrix-cell">
                                    @if ($activity->planned[$month->key] ?? false)
                                        <span class="planned"><x-icon name="calendar" class="size-4" /><span class="sr-only">{{ __('plan.matrix.planned') }}</span></span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        @endforeach
    </table>
</div>
<div class="mt-3" aria-label="{{ __('plan.matrix.legend') }}" role="group">
    <p class="font-bold mb-1">{{ __('plan.matrix.legend') }}</p>
    <ul class="flex flex-wrap gap-2">
        @for ($d = 1; $d <= 5; $d++)
            <li><span class="degree degree-{{ \App\Domain\Planning\Support\PlanMatrix::degreeVariant($d)->value }}">{{ $d }}</span> {{ __('plan.degrees.'.$d) }}</li>
        @endfor
        <li><span class="planned"><x-icon name="calendar" class="size-4" /></span> {{ __('plan.matrix.planned') }}</li>
    </ul>
</div>
