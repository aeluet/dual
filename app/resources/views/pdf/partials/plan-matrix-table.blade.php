{{--
    Planning matrix for the PDFs (RF-PLA-08, E14 report), from App\Domain\Planning\Support\PlanMatrix ($matrix).
    Rows module / IE / activity, columns = months. Degree = number + colour (UX-06, never colour alone),
    planned month = "×". Percentage widths (ADR-0007); <thead> is repeated by dompdf on every page.
    Catalogue texts are Basque only: lang="eu".
--}}
@php
    $months = $matrix->months;
    $monthWidth = $months === [] ? 0 : min(7, round(58 / count($months), 2));
    $labelWidth = 100 - $monthWidth * count($months);
    $colours = ['bad' => 'deg-bad', 'warn' => 'deg-warn', 'good' => 'deg-good'];
@endphp
<table class="grid matrix">
    <thead>
        <tr>
            <th width="{{ $labelWidth }}%"><x-pdf.bilingual key="plan.pdf.rows"/></th>
            @foreach ($months as $month)
                <th width="{{ $monthWidth }}%" class="center">{{ $month->label() }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($matrix->modules as $module)
            <tr class="module-row">
                <td colspan="{{ count($months) + 1 }}">{{ $module->number }} · <span lang="eu">{{ $module->name }}</span></td>
            </tr>
            @foreach ($module->outcomes as $outcome)
                <tr>
                    <td class="outcome"><span class="bold">{{ __('plan.outcome_code', ['module' => $module->number, 'number' => $outcome->number]) }}</span> <span lang="eu">{{ $outcome->text }}</span></td>
                    @foreach ($months as $month)
                        @php
                            $degree = $outcome->degrees[$month->key] ?? null;
                            $colour = $degree !== null ? ($colours[\App\Domain\Planning\Support\PlanMatrix::degreeVariant($degree)->value] ?? '') : '';
                        @endphp
                        <td @class(['center', 'deg '.$colour => $degree !== null])>{{ $degree ?? '' }}</td>
                    @endforeach
                </tr>
                @foreach ($outcome->activities as $activity)
                    <tr class="activity-row">
                        <td class="activity">{{ $activity->description }}</td>
                        @foreach ($months as $month)
                            <td @class(['center', 'planned' => $activity->planned[$month->key] ?? false])>{{ ($activity->planned[$month->key] ?? false) ? '×' : '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        @empty
            <tr><td colspan="{{ count($months) + 1 }}" class="center">—</td></tr>
        @endforelse
    </tbody>
</table>
<p class="tiny muted">
    <span class="bold"><x-pdf.bilingual key="plan.pdf.legend"/>:</span>
    @for ($d = 1; $d <= 5; $d++)
        <span lang="eu">{{ __('plan.degrees.'.$d, [], 'eu') }}</span> / <span lang="es">{{ __('plan.degrees.'.$d, [], 'es') }}</span> ·
    @endfor
    × = <x-pdf.bilingual key="plan.pdf.planned"/>.
</p>
