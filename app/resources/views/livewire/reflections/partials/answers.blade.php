{{-- Read-only answers of a submitted reflection (RF-REF-02). Text is escaped ({{ }}, SEC-14). --}}
<dl class="grid grid-cols-1 gap-y-1">
    @foreach (\App\Domain\Reflections\Models\StudentReflection::QUESTIONS as $question)
        <dt class="font-bold">{{ __('reflections.fields.'.$question) }}</dt>
        <dd class="whitespace-pre-line break-words mb-2">{{ $reflection->answer($question) !== '' ? $reflection->answer($question) : '—' }}</dd>
    @endforeach
    <dt class="font-bold">{{ __('reflections.fields.rating') }}</dt>
    <dd class="mb-2">{{ $reflection->rating !== null ? __('reflections.ratings.'.$reflection->rating) : '—' }}</dd>
    <dt class="font-bold">{{ __('reflections.fields.wants_meeting') }}</dt>
    <dd>
        @if ($reflection->wants_meeting)
            <x-status-chip variant="warn" icon="users" :label="__('reflections.answers.yes')" />
        @else
            {{ __('reflections.answers.no') }}
        @endif
    </dd>
</dl>
