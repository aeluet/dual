{{--
    Official bilingual evaluation ficha (RF-EVA-07, ADR-0007): 3 sheets on 4 A4 pages, as the Excel prints them.
      1 · identification (student, company, centre, instructor in force, tutor);
      2 · learning outcomes of each plan module on the 0–10 grid + the 0·3·5·8·10 scale (RF-EVA-02);
      3 · personal and social competencies with their bands (RF-EVA-03), final grades (§8.4),
          global appreciation, signatures and date.
    Data: $ficha (App\Domain\Evaluation\Pdf\EvaluationFicha). Rendered by PdfRenderer.
--}}
@extends('pdf.layouts.base')

@section('styles')
    .grade-grid th, .grade-grid td { text-align: center; padding: 0.8mm 0.6mm; }
    .grade-grid .name { text-align: left; font-weight: bold; color: #193C6A; font-size: 8.5pt; line-height: 1.15; background: #EEF6FB; }
    .grade-grid .band { font-size: 6.2pt; line-height: 1.1; padding: 0.4mm 0.5mm; text-align: left; vertical-align: top; }
    .grade-grid .band .es { color: #5B6B80; }
    .grade-grid .box { height: 4mm; padding: 0.3mm; font-size: 8pt; color: #5B6B80; }
    .grade-grid .box.marked { background: #FBECEB; color: #B03A36; font-weight: bold; font-size: 10pt; border: 0.6mm solid #B03A36; }
    .grade-grid .exact { font-weight: bold; font-size: 10pt; }
    .final th { font-size: 7pt; padding: 0.8mm 1mm; }
    .final td { padding: 0.8mm 1.5mm; }
    h2.compact { font-size: 9.5pt; margin-top: 1mm; }
    .final td.num { text-align: center; font-size: 10.5pt; font-weight: bold; width: 24mm; }
    .outcome-grid .name { font-weight: normal; color: #1B2A3D; font-size: 8.5pt; }
    .outcome-grid .box { height: 6mm; }
    .scale td, .scale th { font-size: 8.5pt; }
    .comment { border: 0.3mm solid #5B6B80; min-height: 22mm; padding: 2mm; }
    .signature td { height: 24mm; vertical-align: bottom; }
@endsection

@section('footer-label')
    <x-pdf.bilingual key="evaluation.pdf.document_title"/>
@endsection

@section('content')
    @php
        $dash = __('evaluation.pdf.not_graded');
        $rules = $ficha->rules;
        $level = ['eu' => __('evaluation.levels.'.$ficha->cycleLevel, [], 'eu'), 'es' => __('evaluation.levels.'.$ficha->cycleLevel, [], 'es')];
    @endphp

    {{-- ─────────────── SHEET 1 · identification ─────────────── --}}
    @include('pdf.partials.header')

    @if ($ficha->isSample)
        <div class="sample-banner"><x-pdf.bilingual key="evaluation.pdf.sample"/></div>
    @endif

    <h1><x-pdf.bilingual key="evaluation.pdf.heading"/></h1>
    <p class="bold">
        <span lang="eu">{{ __('evaluation.pdf.cycle_line', ['cycle' => $ficha->cycleName], 'eu') }}</span> /
        <span lang="es">{{ __('evaluation.pdf.cycle_line', ['cycle' => $ficha->cycleName], 'es') }}</span>
    </p>
    <p class="muted"><x-pdf.bilingual key="evaluation.pdf.period" :replace="['year' => $ficha->academicYear]"/></p>

    <table class="grid">
        <tr><td colspan="3" class="section-title"><x-pdf.bilingual key="evaluation.pdf.student_section"/></td></tr>
        <tr>
            <td><span class="label"><x-pdf.bilingual key="evaluation.pdf.last_names"/></span><span class="value">{{ $ficha->studentLastNames }}</span></td>
            <td><span class="label"><x-pdf.bilingual key="evaluation.pdf.first_name"/></span><span class="value">{{ $ficha->studentFirstName }}</span></td>
            <td width="32mm"><span class="label"><x-pdf.bilingual key="evaluation.pdf.dni"/></span><span class="value">{{ $ficha->studentDni }}</span></td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td width="50%" class="section-title"><x-pdf.bilingual key="evaluation.pdf.company_section"/></td>
            <td width="50%" class="section-title"><x-pdf.bilingual key="evaluation.pdf.centre_section"/></td>
        </tr>
        <tr>
            <td><span class="label"><x-pdf.bilingual key="evaluation.pdf.company"/></span><span class="value">{{ $ficha->companyName }}</span></td>
            <td>
                <span class="label"><x-pdf.bilingual key="evaluation.pdf.centre"/></span><span class="value bold">{{ mb_strtoupper(config('dual.centre.name')) }}</span>
                <span class="label"><x-pdf.bilingual key="evaluation.pdf.address"/></span>{{ config('dual.centre.address') }}, {{ config('dual.centre.postal_code') }} {{ config('dual.centre.city') }}
            </td>
        </tr>
        <tr>
            <th><x-pdf.bilingual key="evaluation.pdf.instructor"/></th>
            <th><x-pdf.bilingual key="evaluation.pdf.tutor"/></th>
        </tr>
        @foreach (['full_name', 'phone', 'email'] as $field)
            <tr>
                <td><span class="label"><x-pdf.bilingual :key="'evaluation.pdf.'.$field"/></span><span class="value">{{ $ficha->instructor[$field] ?? $dash }}</span></td>
                <td><span class="label"><x-pdf.bilingual :key="'evaluation.pdf.'.$field"/></span><span class="value">{{ $ficha->tutor[$field] ?? $dash }}</span></td>
            </tr>
        @endforeach
    </table>

    <p class="right bold"><x-pdf.bilingual key="evaluation.pdf.sheet" :replace="['number' => 1]"/></p>

    {{-- ─────────────── SHEET 2 · learning outcomes of the plan modules ─────────────── --}}
    <div class="page-break"></div>
    @include('pdf.partials.header')

    <h2><x-pdf.bilingual key="evaluation.pdf.outcomes_title"/> (1)</h2>
    <p class="small muted"><x-pdf.bilingual key="evaluation.pdf.modules_developed"/>. <x-pdf.bilingual key="evaluation.pdf.marked_note"/>.</p>

    <table class="grid grade-grid outcome-grid">
        <tr>
            <th class="name" width="30%"><x-pdf.bilingual key="evaluation.pdf.module"/></th>
            @for ($n = 0; $n <= 10; $n++)
                <th width="5.4%">{{ $n }}</th>
            @endfor
            <th class="exact" width="10.6%"><x-pdf.bilingual key="evaluation.pdf.grade"/></th>
        </tr>
        @forelse ($ficha->modules as $module)
            @php($marked = $module['outcome']?->whole())
            <tr>
                <td class="name" lang="eu">{{ $module['number'] !== null ? $module['number'].' · ' : '' }}{{ $module['name'] }}</td>
                @for ($n = 0; $n <= 10; $n++)
                    <td @class(['box', 'marked' => $marked === $n])>{{ $marked === $n ? 'X' : '' }}</td>
                @endfor
                <td class="exact">{{ $module['outcome']?->format() ?? $dash }}</td>
            </tr>
        @empty
            <tr><td colspan="13" class="center">{{ $dash }}</td></tr>
        @endforelse
    </table>
    <p class="tiny muted">(1) <x-pdf.bilingual key="evaluation.pdf.outcomes_note"/>.</p>

    <h3><x-pdf.bilingual key="evaluation.pdf.criteria_title"/></h3>
    <table class="grid scale">
        <tr>
            <th width="12%"><x-pdf.bilingual key="evaluation.pdf.grade"/></th>
            <th><x-pdf.bilingual key="evaluation.pdf.explanation"/></th>
        </tr>
        @foreach ([0, 3, 5, 8, 10] as $n)
            <tr>
                <td class="center bold">{{ $n }}</td>
                <td><span lang="eu">{{ __('evaluation.scale.'.$n, [], 'eu') }}</span> / <span lang="es">{{ __('evaluation.scale.'.$n, [], 'es') }}</span></td>
            </tr>
        @endforeach
    </table>

    <p class="right bold"><x-pdf.bilingual key="evaluation.pdf.sheet" :replace="['number' => 2]"/></p>

    {{-- ─────────────── SHEET 3 · competencies + final grades ─────────────── --}}
    <div class="page-break"></div>
    @include('pdf.partials.header')

    <h2 class="compact">
        <span lang="eu">{{ __('evaluation.pdf.competencies_subtitle', ['cycle' => mb_strtoupper($ficha->cycleName), 'level' => mb_strtoupper($level['eu'])], 'eu') }} · {{ mb_strtoupper(__('evaluation.pdf.competencies_title', [], 'eu')) }}</span><br>
        <span lang="es">{{ mb_strtoupper(__('evaluation.pdf.competencies_title', [], 'es')) }} · {{ __('evaluation.pdf.competencies_subtitle', ['cycle' => mb_strtoupper($ficha->cycleName), 'level' => mb_strtoupper($level['es'])], 'es') }}</span>
    </h2>
    <p class="small muted">(1) <x-pdf.bilingual key="evaluation.pdf.same_grade_note"/>. <x-pdf.bilingual key="evaluation.pdf.marked_note"/>.</p>

    {{-- The competency name gets its own row above its bands and boxes: the bands get the full width. --}}
    <table class="grid grade-grid">
        <tr>
            @for ($n = 0; $n <= 10; $n++)
                <th width="{{ $n === 10 ? 12 : 8 }}%">{{ $n }}</th>
            @endfor
            <th class="exact" width="8%"><x-pdf.bilingual key="evaluation.pdf.grade"/></th>
        </tr>
        @foreach ($ficha->competencies as $row)
            @php($competency = $row['competency'])
            @php($marked = $row['grade']?->whole())
            <tr>
                <td class="name" colspan="11"><span lang="eu">{{ $competency->name_eu }}</span> / <span lang="es">{{ $competency->name_es }}</span></td>
                <td class="exact" rowspan="3">{{ $row['grade']?->format() ?? $dash }}</td>
            </tr>
            <tr>
                @foreach ($competency->descriptors as $band)
                    <td class="band" colspan="{{ $band['max'] - $band['min'] + 1 }}"><span lang="eu">{{ $band['eu'] }}</span> / <span class="es" lang="es">{{ $band['es'] }}</span></td>
                @endforeach
            </tr>
            <tr>
                @for ($n = 0; $n <= 10; $n++)
                    <td @class(['box', 'marked' => $marked === $n])>{{ $marked === $n ? 'X' : '' }}</td>
                @endfor
            </tr>
        @endforeach
    </table>

    <p class="right bold"><x-pdf.bilingual key="evaluation.pdf.sheet" :replace="['number' => 3]"/></p>

    {{-- Sheet 3 continues on its own page in the original (final grades, global appreciation, signatures). --}}
    <div class="page-break"></div>
    @include('pdf.partials.header')

    <h2 class="compact"><x-pdf.bilingual key="evaluation.pdf.final_title"/></h2>
    <table class="grid final">
        <tr>
            <th><x-pdf.bilingual key="evaluation.pdf.module"/></th>
            <th>(1) <x-pdf.bilingual key="evaluation.pdf.col_outcomes" :replace="['weight' => $rules->outcomesWeight]"/></th>
            <th>(2) <x-pdf.bilingual key="evaluation.pdf.col_competencies" :replace="['weight' => $rules->competenciesWeight]"/></th>
            <th>(3) <x-pdf.bilingual key="evaluation.pdf.col_company"/></th>
            <th><x-pdf.bilingual key="evaluation.pdf.col_contribution" :replace="['weight' => $rules->moduleWeight]"/></th>
        </tr>
        @foreach ($ficha->modules as $module)
            <tr>
                <td lang="eu">{{ $module['number'] !== null ? $module['number'].' · ' : '' }}{{ $module['name'] }}</td>
                <td class="num">{{ $module['outcome']?->format() ?? $dash }}</td>
                <td class="num">{{ $ficha->competencyAverage?->format() ?? $dash }}</td>
                <td class="num">{{ $module['company']?->format() ?? $dash }}</td>
                <td class="num">{{ $module['contribution']?->format() ?? $dash }}</td>
            </tr>
        @endforeach
    </table>
    <p class="tiny muted">(3) <x-pdf.bilingual key="evaluation.pdf.company_note" :replace="['weight' => $rules->moduleWeight]"/>.</p>

    <h3><x-pdf.bilingual key="evaluation.pdf.global"/></h3>
    <div class="comment">{{ $ficha->globalComment }}</div>
    <p class="tiny muted"><span lang="eu">{{ __('evaluation.pdf.board_note', [], 'eu') }}</span> / <span lang="es">{{ __('evaluation.pdf.board_note', [], 'es') }}</span></p>

    <table class="grid signature">
        <tr>
            <th colspan="2"><x-pdf.bilingual key="evaluation.pdf.signatures"/></th>
            <th width="30mm"><x-pdf.bilingual key="evaluation.pdf.date"/></th>
        </tr>
        <tr>
            <td><span class="label"><x-pdf.bilingual key="evaluation.pdf.instructor_signature"/></span>{{ $ficha->instructor['full_name'] }}</td>
            <td><span class="label"><x-pdf.bilingual key="evaluation.pdf.tutor_signature"/></span>{{ $ficha->tutor['full_name'] }}</td>
            <td class="center">{{ $ficha->evaluatedOn?->format('Y/m/d') ?? $dash }}</td>
        </tr>
    </table>

    <p class="right bold"><x-pdf.bilingual key="evaluation.pdf.sheet" :replace="['number' => 3]"/></p>
@endsection
