@props(['inverse' => false])
{{--
    Official centre logo (spec §11.3): logo-color.png on white, logo-white.png on navy (login).
    Source files in resources/images/brand (also used by the PDF header); the web serves static
    copies from public/images/brand (ADR-0013). Height fixed by class (no inline style, ADR-0004);
    the surrounding link keeps its own aria-label.
--}}
<img src="{{ asset($inverse ? 'images/brand/logo-white.png' : 'images/brand/logo-color.png') }}"
     alt="Miguel Altuna LHII"
     {{ $attributes->class(['w-auto', 'h-12' => ! $inverse, 'h-16' => $inverse]) }}>
