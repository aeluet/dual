{{--
    E15 · SEC-28: every datum the app holds about a student (rights of access), in the admin's
    language. Data: $export (BuildStudentDataExport, the same array as the JSON export). Sections
    are rendered generically (recursive partial) so the PDF and the JSON never diverge; field names
    come from retention.export.fields when translated, otherwise the JSON key is shown.
--}}
@extends('pdf.layouts.base')

@section('styles')
    .kv { width: 100%; border-collapse: collapse; margin-bottom: 2mm; }
    .kv th, .kv td { border: 0.3mm solid #D3E2EE; padding: 1mm 1.5mm; vertical-align: top; text-align: left; }
    .kv th { width: 32%; color: #193C6A; font-weight: bold; background: #EEF6FB; }
    .kv td { white-space: pre-line; }
    .item { margin: 0 0 2mm 0; }
@endsection

@section('footer-label')
    {{ __('retention.export.pdf_title') }}
@endsection

@section('content')
    @include('pdf.partials.header')
    <h1>{{ __('retention.export.pdf_title') }}</h1>
    <p class="muted">{{ __('retention.export.pdf_intro', ['date' => $export['generated_at'], 'controller' => $export['controller']]) }}</p>

    <h2>{{ __('retention.export.sections.student') }}</h2>
    @include('pdf.retention.partials.value', ['value' => $export['student']])

    <h2>{{ __('retention.export.sections.account') }}</h2>
    @include('pdf.retention.partials.value', ['value' => $export['account']])

    @foreach ($export['placements'] as $placement)
        <h2 class="page-break">{{ __('retention.export.sections.placement', ['year' => $placement['academic_year'] ?? '', 'cycle' => $placement['cycle'] ?? '']) }}</h2>
        @include('pdf.retention.partials.value', ['value' => $placement])
    @endforeach
@endsection
