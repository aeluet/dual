@props(['status' => null, 'variant' => null, 'label' => null, 'icon' => null])
{{--
    StatusChip (UX-06, C-3): icon + text + colour, never colour alone.
    Usage: <x-status-chip :status="$placement->status" />  (any App\Support\Ui\Chippable)
       or: <x-status-chip variant="warn" icon="clock" :label="__('tasks.state.due_soon')" />
--}}
@php
    $variant = $status instanceof \App\Support\Ui\Chippable ? $status->chipVariant()->value : ($variant ?? 'muted');
    $label = $status instanceof \App\Support\Ui\Chippable ? $status->chipLabel() : (string) $label;
    $icon = $status instanceof \App\Support\Ui\Chippable ? $status->chipIcon() : ($icon ?? 'dot');
@endphp
<span {{ $attributes->class(['chip', 'chip-'.$variant]) }}>
    <x-icon :name="$icon" class="size-4" />
    <span>{{ $label }}</span>
</span>
