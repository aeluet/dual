<div>
    <h1 class="text-2xl mb-6">{{ __('tasks.admin.title') }}</h1>

    <section class="mb-10" aria-labelledby="incomplete-title">
        <h2 id="incomplete-title" class="text-lg mb-2">{{ __('tasks.admin.incomplete_title') }} <span class="text-muted font-normal">({{ $incomplete->count() }})</span></h2>
        @if ($incomplete->isEmpty())
            <div class="card" role="status"><p>{{ __('tasks.admin.incomplete_empty') }}</p></div>
        @else
            <table class="w-full text-left border-collapse">
                <caption class="sr-only">{{ __('tasks.admin.incomplete_title') }}</caption>
                <thead>
                    <tr class="border-b-2 border-brand-navy">
                        <th scope="col" class="py-2 px-3">{{ __('tasks.my.student') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('tasks.admin.cycle') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('tasks.admin.missing') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($incomplete as $row)
                        <tr class="border-b border-line" wire:key="inc-{{ $row['placement']->id }}">
                            <th scope="row" class="py-2 px-3 font-bold">{{ $row['placement']->student->full_name }}</th>
                            <td class="py-2 px-3" lang="eu">{{ $row['placement']->cycle->code ?? '' }}</td>
                            <td class="py-2 px-3">
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($row['missing'] as $missing)
                                        <li><x-status-chip variant="warn" icon="exclamation" :label="__('placements.missing.'.$missing)" /></li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section aria-labelledby="overdue-title">
        <h2 id="overdue-title" class="text-lg mb-2">{{ __('tasks.admin.overdue_title', ['days' => $overdueDays]) }}</h2>
        @if ($overdue->isEmpty())
            <div class="card" role="status"><p>{{ __('tasks.admin.overdue_empty') }}</p></div>
        @endif
        @foreach ($overdue as $tutorId => $tasks)
            @php $tutor = $tasks->first()->placement->tutor; @endphp
            <div class="mb-6" wire:key="tutor-{{ $tutorId }}">
                <h3 class="text-base mb-2">{{ $tutor?->name ?? __('placements.missing.tutor') }} <span class="text-muted font-normal">({{ $tasks->count() }})</span></h3>
                <table class="w-full text-left border-collapse">
                    <caption class="sr-only">{{ __('tasks.admin.overdue_caption', ['tutor' => $tutor?->name ?? '']) }}</caption>
                    <thead>
                        <tr class="border-b-2 border-brand-navy">
                            <th scope="col" class="py-2 px-3">{{ __('tasks.my.task') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('tasks.my.student') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('tasks.my.due_on') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('tasks.admin.days_late') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            <tr class="border-b border-line" wire:key="od-{{ $task->id }}">
                                <th scope="row" class="py-2 px-3 font-bold">{{ \App\Domain\Tasks\Support\TaskLabel::of($task) }}</th>
                                <td class="py-2 px-3">{{ $task->placement->student->full_name }}</td>
                                <td class="py-2 px-3">{{ format_date($task->due_on) }}</td>
                                <td class="py-2 px-3"><x-status-chip :status="\App\Domain\Tasks\Enums\TaskState::Overdue" /> {{ (int) $task->due_on->diffInDays($today) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </section>
</div>
