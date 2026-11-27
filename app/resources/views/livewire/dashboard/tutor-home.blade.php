<div class="flex flex-col gap-8">
    @if ($total === 0)
        <div class="card" role="status">
            <p class="font-bold mb-1">{{ __('dashboard.tutor.empty_title') }}</p>
            <p>{{ __('dashboard.tutor.empty_body') }}</p>
        </div>
    @else
        <section aria-labelledby="tutor-now-title">
            <h2 id="tutor-now-title" class="text-xl mb-3">{{ __('dashboard.tutor.now_title') }}</h2>
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-3 mb-4">
                <div class="card">
                    <dt class="flex items-center gap-2"><x-icon name="exclamation" class="size-5 text-bad" />{{ __('dashboard.tutor.overdue') }}</dt>
                    <dd class="text-3xl font-bold text-brand-navy">{{ $counts['overdue'] }}</dd>
                </div>
                <div class="card">
                    <dt class="flex items-center gap-2"><x-icon name="calendar" class="size-5" />{{ __('dashboard.tutor.this_week') }}</dt>
                    <dd class="text-3xl font-bold text-brand-navy">{{ $counts['this_week'] }}</dd>
                </div>
                <div class="card">
                    <dt class="flex items-center gap-2"><x-icon name="users" class="size-5" />{{ __('dashboard.tutor.students') }}</dt>
                    <dd class="text-3xl font-bold text-brand-navy">{{ $total }}</dd>
                </div>
            </dl>

            <h3 class="text-lg mb-2">{{ __('dashboard.tutor.checklist_title') }}</h3>
            @if ($checklist->isEmpty())
                <p class="card" role="status">{{ __('dashboard.tutor.checklist_empty') }}</p>
            @else
                <ul class="flex flex-col gap-2 mb-3">
                    @foreach ($checklist as ['task' => $task, 'state' => $state])
                        <li class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-line pb-2" wire:key="dash-task-{{ $task->id }}">
                            <x-status-chip :status="$state" />
                            <a href="{{ route('placements.show', $task->placement_id) }}" class="font-bold">{{ \App\Domain\Tasks\Support\TaskLabel::of($task) }} · {{ $task->placement->student->full_name }}</a>
                            <span class="text-muted">{{ format_date($task->due_on) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('tutor.tasks.index') }}" class="inline-flex items-center gap-1">{{ __('dashboard.tutor.all_tasks', ['count' => $pendingCount]) }}<x-icon name="arrow-right" class="size-4" /></a>
        </section>

        <section aria-labelledby="tutor-students-title">
            <h2 id="tutor-students-title" class="text-xl mb-3">{{ __('dashboard.tutor.students_title') }}</h2>
            <ul class="flex flex-col gap-2 mb-3">
                @foreach ($students as $placement)
                    <li class="card flex flex-col gap-1 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4" wire:key="dash-st-{{ $placement->id }}">
                        <a href="{{ route('placements.show', $placement) }}" class="font-bold me-auto">{{ $placement->student->full_name }}</a>
                        <span class="text-muted">{{ $placement->cycle->code ?? '' }} · {{ $placement->company->name ?? __('placements.missing.company') }}</span>
                        @include('tasks.partials.next-task', ['next' => \App\Domain\Tasks\NextTaskResolver::fromAttributes($placement)])
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('placements.index') }}" class="inline-flex items-center gap-1">{{ __('dashboard.tutor.all_students', ['count' => $total]) }}<x-icon name="arrow-right" class="size-4" /></a>
        </section>

        <div class="grid gap-6 md:grid-cols-2">
            <section aria-labelledby="tutor-access-title">
                <h2 id="tutor-access-title" class="text-xl mb-3">{{ __('dashboard.tutor.without_access_title') }} <span class="text-muted font-normal">({{ $withoutAccess->count() }})</span></h2>
                @if ($withoutAccess->isEmpty())
                    <p class="card" role="status">{{ __('dashboard.tutor.without_access_empty') }}</p>
                @else
                    <ul class="flex flex-col gap-1 mb-3">
                        @foreach ($withoutAccess as $placement)
                            <li wire:key="dash-acc-{{ $placement->id }}"><a href="{{ route('placements.show', $placement) }}">{{ $placement->student->full_name }}</a></li>
                        @endforeach
                    </ul>
                    <a href="{{ route('tutor.student-access.index') }}" class="btn btn-secondary"><x-icon name="mail" />{{ __('dashboard.tutor.send_access') }}</a>
                @endif
            </section>

            <section aria-labelledby="tutor-instructor-title">
                <h2 id="tutor-instructor-title" class="text-xl mb-3">{{ __('dashboard.tutor.without_instructor_title') }} <span class="text-muted font-normal">({{ $withoutInstructor->count() }})</span></h2>
                @if ($withoutInstructor->isEmpty())
                    <p class="card" role="status">{{ __('dashboard.tutor.without_instructor_empty') }}</p>
                @else
                    <p class="field-hint">{{ __('dashboard.tutor.without_instructor_hint') }}</p>
                    <ul class="flex flex-col gap-1">
                        @foreach ($withoutInstructor as $placement)
                            <li wire:key="dash-ins-{{ $placement->id }}"><a href="{{ route('placements.show', $placement) }}">{{ $placement->student->full_name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif
</div>
