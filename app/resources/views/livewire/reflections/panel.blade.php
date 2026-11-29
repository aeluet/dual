<section aria-labelledby="reflections-title-{{ $placementId }}">
    <h2 id="reflections-title-{{ $placementId }}" class="text-xl mb-2">{{ __('reflections.panel.title') }}</h2>
    <p class="text-muted mb-4">{{ $isTutor ? __('reflections.panel.intro_tutor') : __('reflections.panel.intro_student') }}</p>

    @if ($rows === [])
        <div class="card" role="status"><p>{{ __('reflections.panel.no_dates') }}</p></div>
    @endif

    <ol class="flex flex-col gap-4">
        @foreach ($rows as $row)
            @php $reflection = $row['reflection']; @endphp
            <li class="card min-w-0" wire:key="reflection-{{ $row['month'] }}">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <h3 id="reflection-{{ $placementId }}-{{ $row['month'] }}" class="text-lg me-auto">{{ $row['label'] }}</h3>
                    <x-status-chip :status="$row['state']" />
                </div>

                @if ($isStudent)
                    @if ($row['current'] && ! $reflection?->isSubmitted())
                        <p class="field-hint mb-3">{{ __('reflections.form.deadline', ['date' => format_date(\App\Domain\Reflections\Support\ReflectionMonths::deadline($row['month']))]) }}</p>
                    @endif
                    @if ($row['canOpen'])
                        <a href="{{ route('student.reflections.edit', ['placement' => $placementId, 'month' => $row['month']]) }}"
                           class="btn {{ $row['current'] ? 'btn-primary' : 'btn-secondary' }}">
                            {{ $row['current'] ? ($reflection ? __('reflections.panel.continue') : __('reflections.panel.write')) : __('reflections.panel.view') }}<span class="sr-only"> {{ $row['label'] }}</span>
                        </a>
                    @endif
                    @if ($reflection?->isSubmitted() && $reflection->tutor_comment)
                        <p class="mt-3"><x-icon name="mail" class="size-4 inline" /> {{ __('reflections.panel.has_comment') }}</p>
                    @endif
                @elseif ($isTutor && $reflection?->isSubmitted())
                    <p class="field-hint mb-3">{{ __('reflections.form.submitted_on', ['date' => format_datetime($reflection->submitted_at)]) }}</p>
                    @include('livewire.reflections.partials.answers', ['reflection' => $reflection])

                    <form wire:submit="saveComment({{ $reflection->id }})" class="mt-4" novalidate>
                        <x-form.textarea name="comments.{{ $reflection->id }}" id="f-comment-{{ $reflection->id }}"
                                         :label="__('reflections.comment.label_for', ['month' => $row['label']])"
                                         :hint="$reflection->wants_meeting ? __('reflections.comment.hint_meeting') : __('reflections.comment.hint')"
                                         rows="3" wire:model="comments.{{ $reflection->id }}" maxlength="{{ $textMax }}" />
                        <button type="submit" class="btn btn-secondary">{{ __('reflections.comment.save') }}<span class="sr-only"> {{ $row['label'] }}</span></button>
                        @if ($reflection->tutor_commented_at)
                            <p class="field-hint mt-2">{{ __('reflections.comment.saved_on', ['date' => format_datetime($reflection->tutor_commented_at)]) }}</p>
                        @endif
                    </form>
                @elseif ($isTutor)
                    <p class="text-muted">{{ __('reflections.panel.not_submitted_'.$row['state']->value) }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
