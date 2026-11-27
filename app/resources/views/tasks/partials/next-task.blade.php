{{--
    "Próxima tarea" cell/fragment (E5 list and file). $next: App\Domain\Tasks\Support\NextTask|null
    (NextTaskResolver::fromAttributes($placement) or NextTask::fromTask($task)).
--}}
@if ($next)
    <span class="inline-flex flex-wrap items-center gap-2">
        <x-status-chip :status="$next->state()" />
        <span>{{ $next->label() }}</span>
        <span class="text-muted">{{ format_date($next->dueOn) }}</span>
    </span>
@else
    <span class="text-muted">{{ __('tasks.next.none') }}</span>
@endif
