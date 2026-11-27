@props(['tabs', 'name', 'active' => false])
<div role="tabpanel" id="{{ $tabs }}-panel-{{ $name }}" aria-labelledby="{{ $tabs }}-tab-{{ $name }}" tabindex="0" @if (! $active) hidden @endif {{ $attributes }}>
    {{ $slot }}
</div>
