@props(['inverse' => false])
{{-- Provisional text logo: the official logo-color.png / logo-white.png files are not available yet (spec §11.3). --}}
<span {{ $attributes->class(['inline-flex flex-col leading-tight', 'text-white' => $inverse, 'text-brand-navy' => ! $inverse]) }}>
    <span class="font-bold text-lg">Miguel Altuna</span>
    <span @class(['text-xs font-bold uppercase tracking-wider', 'text-brand-cyan' => $inverse, 'text-brand-cyan-text' => ! $inverse])>DUAL · LHII</span>
</span>
