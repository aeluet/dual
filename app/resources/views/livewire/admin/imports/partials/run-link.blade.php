<a href="{{ route('admin.imports.show', ['run' => $run->id]) }}" class="inline-flex items-center gap-1 min-h-11">
    {{ __('imports.history.open') }}<span class="sr-only">: {{ $run->original_name }}</span>
    <x-icon name="arrow-right" class="size-4" />
</a>
