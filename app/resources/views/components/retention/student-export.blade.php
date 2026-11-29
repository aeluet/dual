@props(['student'])
{{--
    E15 · SEC-28: "export all the data of this student" (rights of access), admin only, in the
    placement file. Plain POST forms (CSRF), no JavaScript: the file is streamed, never stored.
    Usage: @can('export', $student) <x-retention.student-export :student="$student" /> @endcan
--}}
<section class="card mb-6 min-w-0" aria-labelledby="student-export-title" data-student-export>
    <h2 id="student-export-title" class="text-lg mb-1">{{ __('retention.export.title') }}</h2>
    <p class="field-hint mb-3">{{ __('retention.export.intro') }}</p>
    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        @foreach (['json', 'pdf'] as $format)
            <form method="POST" action="{{ route('admin.retention.students.export', $student->id) }}">
                @csrf
                <input type="hidden" name="format" value="{{ $format }}">
                <button type="submit" class="btn btn-secondary"><x-icon name="document" />{{ __('retention.export.button_'.$format) }}</button>
            </form>
        @endforeach
    </div>
</section>
