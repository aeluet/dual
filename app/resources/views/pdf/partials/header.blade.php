{{--
    Institutional header (spec §11.3). The official ficha shows two logos (Eusko Jaurlaritza /
    FP Euskadi on the left, the centre on the right). The image files are not in the repository yet:
    a dashed text placeholder keeps their place. When they arrive, put them in resources/images/pdf/,
    add that folder to the chroot of PdfRenderer and replace each placeholder with
    <img src="{{ resource_path('images/pdf/<file>.png') }}" alt="…">.
--}}
@php($centre = config('dual.centre'))
<table class="pdf-header">
    <tr>
        <td width="42mm"><div class="logo-placeholder">Eusko Jaurlaritza · FP Euskadi<br>[{{ __('evaluation.pdf.logo_placeholder', [], 'eu') }} / {{ __('evaluation.pdf.logo_placeholder', [], 'es') }}]</div></td>
        <td width="42mm"><div class="logo-placeholder">{{ $centre['name'] }}<br>[{{ __('evaluation.pdf.logo_placeholder', [], 'eu') }} / {{ __('evaluation.pdf.logo_placeholder', [], 'es') }}]</div></td>
        <td class="centre">
            <div class="name">{{ $centre['name'] }}</div>
            <div>{{ $centre['address'] }} · {{ $centre['postal_code'] }} {{ $centre['city'] }}</div>
            <div>{{ $centre['phone'] }}</div>
        </td>
    </tr>
</table>
