{{-- Reasons (SC 3.3.3: they say how to fix it), field diff and periods of a preview row. --}}
@php
    $issues = array_values(array_filter($row->errors ?? [], 'is_array'));
    $diff = $row->payload['diff'] ?? [];
    $data = $row->payload['data'] ?? [];
    $show = function (string $field, ?string $value): string {
        if ($value === null) {
            return '—';
        }
        return match ($field) {
            'contract_type' => \App\Domain\Placements\Enums\ContractType::tryFrom($value)?->label() ?? $value,
            'raw_import' => (string) __('import_placements.preview.raw_changed'),
            default => $value,
        };
    };
@endphp

@if ($issues !== [])
    <ul class="flex flex-col gap-1 mb-2">
        @foreach ($issues as $issue)
            <li @class(['flex gap-1 text-sm', 'text-bad font-bold' => ($issue['level'] ?? '') === 'error', 'text-warn' => ($issue['level'] ?? '') !== 'error'])>
                <x-icon :name="($issue['level'] ?? '') === 'error' ? 'x-circle' : 'exclamation'" class="size-4 mt-0.5 shrink-0" />
                <span><span class="sr-only">{{ __('imports.preview.level.'.($issue['level'] ?? 'warning')) }}: </span>{{ \App\Domain\Imports\Support\Issue::message($issue) }}</span>
            </li>
        @endforeach
    </ul>
@endif

@if ($diff !== [] && in_array($row->action, [\App\Domain\Imports\Enums\ImportRowAction::Update, \App\Domain\Imports\Enums\ImportRowAction::Conflict], true))
    <details class="text-sm" @if (count($diff) <= 4) open @endif>
        <summary class="cursor-pointer min-h-6 font-bold">{{ trans_choice('import_placements.preview.changes', count($diff), ['count' => count($diff)]) }}</summary>
        <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 mt-1">
            @foreach ($diff as $field => $change)
                <dt class="font-bold">{{ __('import_placements.fields.'.$field) }}</dt>
                <dd>
                    <span class="sr-only">{{ __('import_placements.preview.before') }}</span><del class="text-muted">{{ $show($field, $change['old']) }}</del>
                    <x-icon name="arrow-right" class="size-3 inline" />
                    <span class="sr-only">{{ __('import_placements.preview.after') }}</span><ins class="no-underline font-bold">{{ $show($field, $change['new']) }}</ins>
                </dd>
            @endforeach
        </dl>
    </details>
@endif

@if ($kind === \App\Domain\Imports\Enums\ImportKind::Calendar && ! empty($data['periods']))
    <details class="text-sm">
        <summary class="cursor-pointer min-h-6 font-bold">{{ trans_choice('import_calendar.preview.periods', count($data['periods']), ['count' => count($data['periods'])]) }}</summary>
        <ul class="flex flex-col gap-1 mt-1">
            @foreach ($data['periods'] as $p)
                <li>
                    {{ format_date(\Carbon\CarbonImmutable::parse($p['starts_on'])) }} – {{ format_date(\Carbon\CarbonImmutable::parse($p['ends_on'])) }}
                    · {{ implode(' ', array_map(fn ($d) => __('import_calendar.weekdays.'.$d), $p['weekdays'] ?? [])) }}
                    · {{ $p['slot1_start'] ?? '' }}–{{ $p['slot1_end'] ?? '' }}@if ($p['slot2_start']) / {{ $p['slot2_start'] }}–{{ $p['slot2_end'] }}@endif
                    @if ($p['rotating_shifts']) · {{ __('import_calendar.preview.rotating') }}@endif
                    · {{ __('import_calendar.preview.hours', ['day' => format_decimal($p['hours_per_day'] ?? 0, 2), 'total' => $p['total_hours'] ?? 0]) }}
                </li>
            @endforeach
        </ul>
    </details>
    @if (! empty($row->payload['display']['placement']))
        <p class="text-sm mt-1">{{ __('import_calendar.preview.matched_to', ['name' => $row->payload['display']['placement'], 'company' => $row->payload['display']['company'] ?? '—']) }}</p>
    @endif
@endif

@if ($kind === \App\Domain\Imports\Enums\ImportKind::Outcomes && $row->action === \App\Domain\Imports\Enums\ImportRowAction::Update)
    <p class="text-sm">
        @if (($row->payload['was_active'] ?? true) === false)
            {{ __('catalog.import.reactivated') }}
        @endif
        @if (($row->payload['old'] ?? null) !== ($data['name'] ?? $data['text'] ?? null))
            <span class="block">{{ __('catalog.import.before') }} <span lang="eu" class="text-muted">{{ $row->payload['old'] ?? '' }}</span></span>
        @endif
    </p>
@endif
