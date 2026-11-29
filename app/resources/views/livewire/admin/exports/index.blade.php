<div @if ($hasPending) wire:poll.5s="refresh" @endif>
    <h1 class="text-2xl mb-2">{{ __('exports.title') }}</h1>
    <p class="mb-6 text-muted">{{ __('exports.intro', ['hours' => $ttl]) }}</p>

    <section class="card mb-8" aria-labelledby="exports-new-title">
        <h2 id="exports-new-title" class="text-lg mb-3">{{ __('exports.new_title') }}</h2>
        <div class="max-w-sm">
            <x-placements.select name="year" :label="__('exports.year')" :options="$years" :placeholder="__('exports.all_years')" wire:model="year" />
        </div>
        <ul class="grid gap-4 md:grid-cols-3">
            @foreach ($kinds as $kind)
                <li class="border border-line rounded p-4 flex flex-col gap-3" wire:key="kind-{{ $kind->value }}">
                    <h3 class="text-base font-bold">{{ $kind->label() }}</h3>
                    <p class="text-sm text-muted flex-1">{{ __('exports.descriptions.'.$kind->value) }}</p>
                    <button type="button" class="btn btn-secondary self-start" wire:click="request('{{ $kind->value }}')" data-export-kind="{{ $kind->value }}">
                        <x-icon name="document" />{{ __('exports.request') }}
                    </button>
                </li>
            @endforeach
        </ul>
        <p class="text-sm text-muted mt-4">{{ __('exports.list_hint') }}</p>
    </section>

    <section aria-labelledby="exports-mine-title">
        <h2 id="exports-mine-title" class="text-lg mb-3">{{ __('exports.mine_title') }}</h2>
        @if ($exports->isEmpty())
            <div class="card" role="status"><p>{{ __('exports.empty') }}</p></div>
        @else
            <ul class="flex flex-col gap-3" data-exports-list>
                @foreach ($exports as $export)
                    <li class="card flex flex-wrap items-center gap-x-6 gap-y-2" wire:key="export-{{ $export->id }}">
                        <div class="flex-1 min-w-0">
                            <p class="font-bold">{{ $export->kind->label() }}</p>
                            <p class="text-sm text-muted">
                                {{ __('exports.requested_at', ['date' => format_datetime($export->created_at)]) }}
                                @if ($export->rows !== null) · {{ trans_choice('exports.rows', $export->rows, ['count' => $export->rows]) }} @endif
                                @if ($export->isDownloadable()) · {{ __('exports.expires_at', ['date' => format_datetime($export->expires_at)]) }} @endif
                            </p>
                        </div>
                        <x-status-chip :status="$export->status" />
                        @if ($export->isDownloadable())
                            <a href="{{ route('admin.exports.download', $export->id) }}" class="btn btn-primary">
                                <x-icon name="document" />{{ __('exports.download') }}<span class="sr-only">: {{ $export->kind->label() }}, {{ format_datetime($export->created_at) }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
