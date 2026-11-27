<div>
    <nav aria-label="{{ __('placement_file.breadcrumb') }}" class="mb-2">
        <a href="{{ route('admin.tutors.index') }}" class="inline-flex items-center gap-1"><x-icon name="arrow-left" class="size-4" />{{ __('tutors.index.title') }}</a>
    </nav>
    <h1 class="text-2xl mb-2">{{ __('tutors.cycles.title', ['name' => $tutor->name]) }}</h1>
    <p class="mb-6 text-muted">{{ __('tutors.cycles.intro') }}</p>

    <section class="card mb-6 max-w-3xl" aria-labelledby="cycles-list">
        <h2 id="cycles-list" class="text-lg mb-3">{{ __('tutors.fields.cycles') }}</h2>
        @if ($entries->isEmpty())
            <p role="status">{{ __('tutors.cycles.empty') }}</p>
        @else
            <ul class="flex flex-col gap-2">
                @foreach ($entries as $entry)
                    @php($count = (int) ($inUse[$entry->cycle_id] ?? 0))
                    <li class="flex flex-wrap items-center gap-3 border-b border-line pb-2" wire:key="tc-{{ $entry->id }}">
                        <span class="me-auto"><span class="font-bold">{{ $entry->cycle->code }}</span> · <span lang="eu">{{ $entry->cycle->name_eu }}</span>
                            <span class="chip {{ $entry->origin->value === 'auto' ? 'chip-muted' : 'chip-navy' }} ms-2">{{ $entry->origin->label() }}</span>
                            @if ($count > 0)<span class="text-sm text-muted ms-2">{{ trans_choice('tutors.cycles.students', $count, ['count' => $count]) }}</span>@endif
                        </span>
                        @if ($count === 0)
                            <button type="button" class="btn btn-secondary" wire:click="remove({{ $entry->cycle_id }})"
                                    wire:confirm="{{ __('tutors.cycles.remove_confirm', ['cycle' => $entry->cycle->code, 'name' => $tutor->name]) }}">
                                {{ __('ui.delete') }}<span class="sr-only">: {{ $entry->cycle->code }}</span>
                            </button>
                        @else
                            <span class="text-sm text-muted">{{ __('tutors.cycles.locked') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($available !== [])
        <section class="card max-w-3xl" aria-labelledby="cycles-add">
            <h2 id="cycles-add" class="text-lg mb-3">{{ __('tutors.cycles.add_title') }}</h2>
            <form wire:submit="add" novalidate class="flex flex-wrap items-end gap-3">
                <div class="grow"><x-placements.select name="cycleId" :label="__('tutors.fields.cycle')" :options="$available" :placeholder="__('students.create.choose')" wire:model="cycleId" required /></div>
                <button type="submit" class="btn btn-primary mb-4">{{ __('tutors.cycles.add') }}</button>
            </form>
        </section>
    @endif
</div>
