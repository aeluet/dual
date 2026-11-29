<div>
    <h1 class="text-2xl mb-4">{{ __('tasks.my.title') }}</h1>

    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 mb-6">
        <div class="flex items-center gap-2 min-h-11">
            <input type="checkbox" id="show-done" wire:model.live="showDone" class="size-5 accent-brand-navy">
            <label for="show-done">{{ __('tasks.my.show_done') }}</label>
        </div>
        {{-- E16 · RF-TAR-07: weekly digest opt-out (ADR-0021). --}}
        <a href="{{ route('tutor.digest.preferences') }}" class="inline-flex items-center gap-2 min-h-11" data-digest-link><x-icon name="mail" />{{ __('digest.preferences.link') }}</a>
    </div>

    @if ($groups->isEmpty())
        <div class="card" role="status"><p>{{ __('tasks.my.empty') }}</p></div>
    @endif

    @foreach ($groups as $key => $group)
        <section class="mb-8" aria-labelledby="group-{{ $key }}" wire:key="group-{{ $key }}">
            <h2 id="group-{{ $key }}" class="text-lg mb-2 flex items-center gap-2">
                <x-status-chip :status="$group['state']" />
                <span class="text-muted font-normal">({{ $group['tasks']->count() }})</span>
            </h2>
            <table class="w-full text-left border-collapse">
                <caption class="sr-only">{{ __('tasks.my.caption', ['state' => $group['state']->label()]) }}</caption>
                <thead>
                    <tr class="border-b-2 border-brand-navy">
                        <th scope="col" class="py-2 px-3">{{ __('tasks.my.task') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('tasks.my.student') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('tasks.my.due_on') }}</th>
                        <th scope="col" class="py-2 px-3"><span class="sr-only">{{ __('tasks.my.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['tasks'] as $task)
                        <tr class="border-b border-line" wire:key="task-{{ $task->id }}">
                            <th scope="row" class="py-2 px-3 font-bold">
                                {{ \App\Domain\Tasks\Support\TaskLabel::of($task) }}
                                @if ($task->due_on_overridden)
                                    <span class="text-muted font-normal">· {{ __('tasks.my.moved') }}</span>
                                @endif
                            </th>
                            <td class="py-2 px-3">{{ $task->placement->student->full_name }}</td>
                            <td class="py-2 px-3">{{ format_date($task->due_on) }}</td>
                            <td class="py-2 px-3">
                                @if ($task->type === $followUpType && $task->status === \App\Domain\Tasks\Enums\TaskStatus::Pending)
                                    <button type="button" class="btn btn-secondary" wire:click="editDate({{ $task->id }})">
                                        <x-icon name="calendar" />{{ __('tasks.my.move') }}
                                        <span class="sr-only">{{ \App\Domain\Tasks\Support\TaskLabel::of($task) }}, {{ $task->placement->student->full_name }}</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endforeach

    <x-confirm-dialog id="reschedule-task" :title="__('tasks.my.move_title')">
        @if ($editing)
            <p class="mb-4">{{ __('tasks.my.move_body', ['task' => \App\Domain\Tasks\Support\TaskLabel::of($editing), 'student' => $editing->placement->student->full_name]) }}</p>
        @endif
        <x-form.input name="newDate" type="date" :label="__('tasks.my.new_date')" wire:model="newDate" required />
        <x-slot:actions>
            <button type="button" class="btn btn-primary" wire:click="reschedule">{{ __('ui.save') }}</button>
        </x-slot:actions>
    </x-confirm-dialog>
</div>
