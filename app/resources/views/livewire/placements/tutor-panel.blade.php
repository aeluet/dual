<section class="mb-8" aria-labelledby="tutor-title">
    <h2 id="tutor-title" class="text-xl mb-4">{{ __('tutors.panel.title') }}</h2>
    <div class="card">
        @if ($current)
            <p><span class="font-bold">{{ __('tutors.panel.current') }}:</span> {{ $current->name }}
                · <a href="mailto:{{ $current->email }}">{{ $current->email }}</a></p>
        @else
            <p><x-status-chip variant="warn" icon="exclamation" :label="__('placements.missing.tutor')" /></p>
            @unless ($canAssign)
                <p class="mt-2 text-muted">{{ __('tutors.panel.admin_assigns') }}</p>
            @endunless
        @endif

        @if ($canAssign)
            <form wire:submit="prepare" class="mt-4 max-w-xl" novalidate>
                <x-placements.select name="tutorId" :label="$current ? __('tutors.panel.change') : __('tutors.panel.assign')"
                                     :hint="__('tutors.workload.hint')" :options="$options" :placeholder="__('tutors.panel.choose')" wire:model="tutorId" required />
                @if ($suggestions !== [])
                    <div class="mb-4">
                        <p class="font-bold">{{ __('tutors.suggest.title') }}</p>
                        <ul class="flex flex-wrap gap-2 mt-1">
                            @foreach ($suggestions as $s)
                                <li><button type="button" class="btn btn-link" wire:click="$set('tutorId', '{{ $s['tutor_id'] }}')">
                                    {{ $s['name'] }} — {{ trans_choice('tutors.suggest.reason_'.$s['reason'], $s['matches'], ['count' => $s['matches']]) }}
                                </button></li>
                            @endforeach
                        </ul>
                        <p class="field-hint">{{ __('tutors.suggest.hint') }}</p>
                    </div>
                @endif
                <button type="submit" class="btn btn-primary">{{ $current ? __('tutors.panel.change') : __('tutors.panel.assign') }}</button>
            </form>

            <x-confirm-dialog :id="'confirm-tutor-'.$placement->id" :title="__('tutors.assign.confirm_title')" :confirm-label="__('tutors.panel.assign')" confirm-action="assign">
                <p>{{ __('tutors.assign.confirm_one', ['student' => $placement->student->full_name, 'tutor' => $this->selectedTutorName()]) }}</p>
                @if ($current)<p class="mt-2">{{ __('tutors.assign.confirm_change', ['previous' => $current->name]) }}</p>@endif
            </x-confirm-dialog>
        @endif
    </div>

    @if ($canSee && $history->isNotEmpty())
        <h3 class="text-lg mt-6 mb-2">{{ __('tutors.panel.history') }}</h3>
        <ul class="flex flex-col gap-2">
            @foreach ($history as $row)
                <li class="border-b border-line pb-2" wire:key="tutor-row-{{ $row->id }}">
                    <span class="font-bold">{{ $row->tutor?->name }}</span>:
                    {{ format_date($row->from_date) }} – {{ $row->to_date ? format_date($row->to_date) : __('tutors.panel.now') }}
                    @if ($row->assigner)<span class="text-muted text-sm">· {{ __('tutors.panel.assigned_by', ['name' => $row->assigner->name]) }}</span>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
