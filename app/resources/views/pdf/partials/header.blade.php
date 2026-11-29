{{--
    Institutional header (spec §11.3), as in the official ficha: Eusko Jaurlaritza and FP Euskadi
    on the left, the centre logo on the right, then the centre name and address (selectable text).
    Images are local files under resources/images/brand (in the dompdf chroot, ADR-0007); no remote URLs.
--}}
@php($centre = config('dual.centre'))
@php($brand = resource_path('images/brand'))
<table class="pdf-header">
    <tr>
        <td width="55%">
            <img class="logo-gov" src="{{ $brand }}/eusko-jaurlaritza.png" alt="Eusko Jaurlaritza / Gobierno Vasco">
            <img class="logo-fp" src="{{ $brand }}/fp-euskadi.png" alt="FP Euskadi">
        </td>
        <td class="centre">
            <img class="logo-centre" src="{{ $brand }}/logo-color.png" alt="{{ $centre['name'] }}"><br>
            <span class="name">{{ $centre['name'] }}</span> · {{ $centre['address'] }} · {{ $centre['postal_code'] }} {{ $centre['city'] }}@if ($centre['phone']) · {{ $centre['phone'] }}@endif
        </td>
    </tr>
</table>
