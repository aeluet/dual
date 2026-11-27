<section aria-labelledby="history-title">
    <h2 id="history-title" class="text-xl mb-4">{{ __('placement_file.history.title') }}</h2>

    @if ($activities->isEmpty())
        <p class="card" role="status">{{ __('placement_file.history.empty') }}</p>
    @else
        <ol class="flex flex-col gap-4">
            @foreach ($activities as $activity)
                <li class="card" wire:key="activity-{{ $activity->id }}">
                    <p class="font-bold">
                        <time datetime="{{ $activity->created_at?->toIso8601String() }}">{{ format_datetime($activity->created_at) }}</time>
                        · {{ $activity->causer?->name ?? __('placement_file.history.system') }}
                        · {{ __('placement_file.history.events.'.($activity->event ?? 'updated')) }}
                    </p>
                    @if (($entries[$activity->id] ?? []) !== [])
                        <dl class="mt-2 grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                            @foreach ($entries[$activity->id] as $row)
                                <dt class="text-muted">{{ $row['field'] }}</dt>
                                <dd><span class="sr-only">{{ __('placement_file.history.from') }}</span> {{ $row['old'] }}
                                    <x-icon name="arrow-right" class="size-4 inline" />
                                    <span class="sr-only">{{ __('placement_file.history.to') }}</span> {{ $row['new'] }}</dd>
                            @endforeach
                        </dl>
                    @endif
                </li>
            @endforeach
        </ol>
        {{ $activities->links('components.pagination') }}
    @endif
</section>
