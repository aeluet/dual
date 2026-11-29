{{--
    Base layout of every generated PDF (ADR-0007). Rendered only by App\Support\Pdf\PdfRenderer (dompdf).

    Why this view has a <style> block: PDF templates never reach a browser, so the CSP of ADR-0004
    (no inline styles) does not apply; dompdf cannot load Vite/Tailwind assets and only understands
    CSS 2.1 + some CSS3. resources/views/pdf/** is therefore excluded from the CSP view test
    (tests/Arch/CspViewsTest.php). Still forbidden here: script tags, unescaped Blade output and remote URLs.

    Fonts: Carlito (OFL, metric-compatible with Calibri, spec §11.2 / C-4) embedded from
    resources/fonts/carlito/ttf (subset). Colours: brand tokens of spec §11.1.

    Slots: @section('content'). Variables: $pdf (App\Support\Pdf\PdfDocument).
--}}
@php
    $fontDir = resource_path('fonts/carlito/ttf');
    $centre = config('dual.centre');
@endphp
<!DOCTYPE html>
<html lang="{{ $pdf->lang }}">
<head>
    <meta charset="utf-8">
    <title>{{ $pdf->title }}</title>
    <style>
        @font-face { font-family: 'Carlito'; font-style: normal; font-weight: normal; src: url('{{ $fontDir }}/Carlito-Regular.ttf') format('truetype'); }
        @font-face { font-family: 'Carlito'; font-style: normal; font-weight: bold; src: url('{{ $fontDir }}/Carlito-Bold.ttf') format('truetype'); }
        @font-face { font-family: 'Carlito'; font-style: italic; font-weight: normal; src: url('{{ $fontDir }}/Carlito-Italic.ttf') format('truetype'); }
        @font-face { font-family: 'Carlito'; font-style: italic; font-weight: bold; src: url('{{ $fontDir }}/Carlito-BoldItalic.ttf') format('truetype'); }

        @page { margin: 14mm 12mm 18mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: 'Carlito', sans-serif; font-size: 9.5pt; line-height: 1.25; color: #1B2A3D; margin: 0; }
        h1, h2, h3 { color: #193C6A; margin: 0; font-weight: bold; }
        h1 { font-size: 13pt; }
        h2 { font-size: 11pt; margin: 3mm 0 1.5mm; }
        h3 { font-size: 10pt; }
        p { margin: 0 0 1.5mm; }
        .muted { color: #5B6B80; }
        .small { font-size: 8pt; }
        .tiny { font-size: 7pt; }
        .bold { font-weight: bold; }
        .center { text-align: center; }
        .right { text-align: right; }
        .page-break { page-break-before: always; }

        /* Institutional header (spec §11.3): logos of the evaluation template + centre address. */
        .pdf-header { width: 100%; border-collapse: collapse; margin-bottom: 3mm; }
        .pdf-header td { vertical-align: middle; padding: 0; }
        .pdf-header img { vertical-align: middle; }
        .pdf-header .logo-gov { height: 14mm; }
        .pdf-header .logo-fp { height: 13mm; margin-left: 2mm; }
        .pdf-header .logo-centre { height: 14mm; }
        .pdf-header .centre { text-align: right; font-size: 8pt; color: #5B6B80; }
        .pdf-header .centre .name { color: #193C6A; font-weight: bold; }

        /* Fixed footer on every page. */
        .pdf-footer { position: fixed; bottom: -11mm; left: 0; right: 0; height: 8mm; font-size: 7.5pt; color: #5B6B80; border-top: 0.3mm solid #D3E2EE; padding-top: 1.5mm; }
        .pdf-footer .pagenum:before { content: counter(page); }

        /* Bordered form tables (the official ficha is a grid). */
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 3mm; }
        table.grid th, table.grid td { border: 0.3mm solid #5B6B80; padding: 1.2mm 1.5mm; vertical-align: top; text-align: left; }
        table.grid th { background: #EEF6FB; color: #193C6A; font-weight: bold; }
        table.grid .label { color: #5B6B80; font-size: 8pt; display: block; }
        table.grid .value { font-size: 10pt; }
        .section-title { background: #193C6A; color: #FFFFFF; font-weight: bold; padding: 1.2mm 1.5mm; }
        .sample-banner { border: 0.4mm solid #965700; color: #965700; text-align: center; font-weight: bold; padding: 1mm; margin-bottom: 2mm; }

        /* Planning matrix (pdf/partials/plan-matrix-table): degree = number + colour, never colour alone. */
        table.matrix th, table.matrix td { font-size: 7.5pt; padding: 0.8mm 1mm; }
        table.matrix .module-row td { background: #EEF6FB; color: #193C6A; font-weight: bold; font-size: 8.5pt; }
        table.matrix .activity { padding-left: 4mm; color: #5B6B80; }
        table.matrix .deg { font-weight: bold; font-size: 8.5pt; }
        table.matrix .deg-bad { background: #FBECEB; color: #B03A36; }
        table.matrix .deg-warn { background: #FDF3E3; color: #965700; }
        table.matrix .deg-good { background: #E8F5EC; color: #1E6B3A; }
        table.matrix .planned { background: #EEF6FB; color: #193C6A; font-weight: bold; }

        @yield('styles')
    </style>
</head>
<body>
    <div class="pdf-footer">
        <table width="100%"><tr>
            <td>{{ $centre['name'] }} · {{ $centre['address'] }}, {{ $centre['postal_code'] }} {{ $centre['city'] }}</td>
            <td class="right">@yield('footer-label') · <span lang="eu">{{ __('evaluation.pdf.page', [], 'eu') }}</span> / <span lang="es">{{ __('evaluation.pdf.page', [], 'es') }}</span> <span class="pagenum"></span></td>
        </tr></table>
    </div>

    @yield('content')
</body>
</html>
