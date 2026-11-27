<div class="flex flex-wrap items-center gap-2">
    <x-status-chip :status="$placement->status" />
    @if ($missing !== [])
        <x-status-chip variant="warn" icon="exclamation" :label="__('placement_file.incomplete')" aria-describedby="missing-list" />
        <ul id="missing-list" class="text-sm text-muted list-disc ps-5 w-full sm:w-auto">
            @foreach ($missing as $key)
                <li>{{ __('placements.missing.'.$key) }}</li>
            @endforeach
        </ul>
    @endif
</div>
