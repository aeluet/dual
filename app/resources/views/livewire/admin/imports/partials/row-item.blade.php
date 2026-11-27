{{-- Who / what the preview row is about. Catalogue texts are Basque only (UX-12). --}}
@php $data = $row->payload['data'] ?? []; @endphp
@switch($kind)
    @case(\App\Domain\Imports\Enums\ImportKind::Placements)
        <span class="block">{{ $row->payload['display']['name'] ?? '—' }}</span>
        @if (! empty($row->payload['display']['dni']))
            <span class="block text-sm font-normal text-muted">{{ __('import_placements.preview.dni', ['dni' => $row->payload['display']['dni']]) }}</span>
        @endif
        <span class="block text-sm font-normal">{{ $row->payload['display']['cycle'] ?? '' }}</span>
        <span class="block text-sm font-normal">{{ $row->payload['display']['company'] ?? '' }}</span>
        @break
    @case(\App\Domain\Imports\Enums\ImportKind::Calendar)
        <span class="block">{{ $data['student_name'] ?? __('import_calendar.preview.no_student') }}</span>
        <span class="block text-sm font-normal" lang="eu">{{ $data['cycle_name'] ?? '' }}@if (! empty($data['course'])) · {{ $data['course'] }}@endif</span>
        <span class="block text-sm font-normal">{{ $data['company_name'] ?? '' }}</span>
        @break
    @default
        @if (($data['type'] ?? '') === 'module')
            <span class="block">{{ __('catalog.module_number', ['number' => $data['number'] ?? '?']) }}</span>
            <span class="block font-normal" lang="eu">{{ $data['name'] ?? '' }}</span>
        @else
            <span class="block">{{ __('catalog.outcome_number', ['module' => $data['module_number'] ?? '?', 'number' => $data['number'] ?? '?']) }}</span>
            <span class="block font-normal text-sm" lang="eu">{{ $data['text'] ?? '' }}</span>
        @endif
@endswitch
