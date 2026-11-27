{{-- Preview row type: icon + text + colour (UX-06). --}}
@php
    [$variant, $icon] = match ($action) {
        \App\Domain\Imports\Enums\ImportRowAction::Create => ['good', 'check-circle'],
        \App\Domain\Imports\Enums\ImportRowAction::Update => ['navy', 'info'],
        \App\Domain\Imports\Enums\ImportRowAction::Unchanged => ['muted', 'minus-circle'],
        \App\Domain\Imports\Enums\ImportRowAction::Error => ['bad', 'x-circle'],
        \App\Domain\Imports\Enums\ImportRowAction::Conflict => ['warn', 'exclamation'],
        \App\Domain\Imports\Enums\ImportRowAction::PendingMatch => ['warn', 'clock'],
        \App\Domain\Imports\Enums\ImportRowAction::Deactivate => ['muted', 'minus-circle'],
    };
@endphp
<x-status-chip :variant="$variant" :icon="$icon" :label="$action->label()" />
