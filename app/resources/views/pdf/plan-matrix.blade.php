{{--
    RF-PLA-08 · the planning matrix of an individual plan, exported to PDF (landscape: dompdf cannot
    mix orientations, so it is its own document, ADR-0007). Data:
      $matrix    App\Domain\Planning\Support\PlanMatrix (MatrixBuilder::forPlan)
      $info      array{student: string, cycle: string, year: string, company: ?string, status: string}
    Rendered by PdfRenderer from App\Http\Controllers\Planning\PlanMatrixPdfController.
--}}
@extends('pdf.layouts.base')

@section('footer-label')
    <x-pdf.bilingual key="plan.pdf.title"/>
@endsection

@section('content')
    @include('pdf.partials.header')

    <h1><x-pdf.bilingual key="plan.pdf.title"/></h1>
    <table class="grid">
        <tr>
            <td width="34%"><span class="label"><x-pdf.bilingual key="plan.pdf.student"/></span><span class="value">{{ $info['student'] }}</span></td>
            <td width="34%"><span class="label"><x-pdf.bilingual key="plan.pdf.cycle"/></span><span class="value" lang="eu">{{ $info['cycle'] }}</span> · {{ $info['year'] }}</td>
            <td><span class="label"><x-pdf.bilingual key="plan.pdf.company"/></span><span class="value">{{ $info['company'] ?? '—' }}</span></td>
        </tr>
    </table>
    <p class="small muted"><x-pdf.bilingual key="plan.pdf.intro"/> · <x-pdf.bilingual key="plan.pdf.generated" :replace="['date' => $info['generated']]"/></p>

    @include('pdf.partials.plan-matrix-table', ['matrix' => $matrix])
@endsection
