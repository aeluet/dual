{{-- Import run status: icon + text + colour (UX-06). --}}
@php
    [$variant, $icon] = match ($run->status) {
        \App\Domain\Imports\Enums\ImportRunStatus::Applied => ['good', 'check-circle'],
        \App\Domain\Imports\Enums\ImportRunStatus::Parsed => ['navy', 'clipboard'],
        \App\Domain\Imports\Enums\ImportRunStatus::Failed => ['bad', 'x-circle'],
        \App\Domain\Imports\Enums\ImportRunStatus::Discarded => ['muted', 'minus-circle'],
        default => ['warn', 'clock'],
    };
@endphp
<x-status-chip :variant="$variant" :icon="$icon" :label="$run->status->label()" />
