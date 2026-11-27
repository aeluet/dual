@props(['name' => 'dot'])
{{-- Decorative icon: always paired with visible text or an aria-label on its control. --}}
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('home')<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>@break
        @case('users')<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2c2.8.4 5 2.8 5 5.8"/>@break
        @case('check-circle')<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/>@break
        @case('x-circle')<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>@break
        @case('minus-circle')<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>@break
        @case('exclamation')<path d="M12 3l10 18H2L12 3z"/><path d="M12 10v4"/><path d="M12 17.5v.5"/>@break
        @case('info')<circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><path d="M12 7.5v.5"/>@break
        @case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
        @case('calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>@break
        @case('flag')<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>@break
        @case('play')<circle cx="12" cy="12" r="9"/><path d="M10 8.5l5 3.5-5 3.5z"/>@break
        @case('clipboard')<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 12h6M9 16h4"/>@break
        @case('mail')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>@break
        @case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
        @case('close')<path d="M6 6l12 12M18 6L6 18"/>@break
        @case('logout')<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>@break
        @case('chevron-up')<path d="M6 15l6-6 6 6"/>@break
        @case('chevron-down')<path d="M6 9l6 6 6-6"/>@break
        @case('chevron-up-down')<path d="M8 9l4-4 4 4"/><path d="M8 15l4 4 4-4"/>@break
        @case('arrow-left')<path d="M19 12H5M11 6l-6 6 6 6"/>@break
        @case('arrow-right')<path d="M5 12h14M13 6l6 6-6 6"/>@break
        @case('upload')<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/>@break
        @case('document')<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/>@break
        @case('shield')<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>@break
        @case('globe')<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>@break
        @default<circle cx="12" cy="12" r="3"/>
    @endswitch
</svg>
