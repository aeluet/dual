<span class="inline-flex flex-wrap items-center gap-2">
    @forelse ($tutor->cycles as $cycle)
        <span class="chip chip-navy">{{ $cycle->code }} <span class="font-normal">({{ \App\Domain\Catalog\Enums\TutorCycleOrigin::from($cycle->pivot->origin instanceof \BackedEnum ? $cycle->pivot->origin->value : (string) $cycle->pivot->origin)->label() }})</span></span>
    @empty
        <span class="text-muted">—</span>
    @endforelse
    <a href="{{ route('admin.tutors.cycles', $tutor) }}" class="text-sm">{{ __('tutors.cycles.manage') }}<span class="sr-only">: {{ $tutor->name }}</span></a>
</span>
