<a href="{{ route('placements.show', $placement) }}">{{ $placement->student->full_name }}</a>
@if ($placement->source === \App\Domain\Placements\Enums\PlacementSource::Manual)
    <span class="block text-sm text-muted font-normal">{{ __('placements.sources.manual') }}</span>
@endif
