<div class="flex flex-col gap-8">
    <div class="max-w-xs">
        <label for="dash-year" class="field-label">{{ __('dashboard.admin.year') }}</label>
        <select id="dash-year" class="field-input" wire:model.live="year">
            <option value="all" @selected($selectedYear === 'all')>{{ __('dashboard.admin.all_years') }}</option>
            @foreach ($years as $y)
                <option value="{{ $y->id }}" @selected($selectedYear === (string) $y->id)>{{ $y->code }}</option>
            @endforeach
        </select>
    </div>

    <section aria-labelledby="admin-summary-title">
        <h2 id="admin-summary-title" class="text-xl mb-3">{{ __('dashboard.admin.summary_title') }}</h2>
        @if ($total === 0)
            <div class="card" role="status">
                <p class="font-bold mb-1">{{ __('dashboard.admin.empty_title') }}</p>
                <p>{{ __('dashboard.admin.empty_body') }}</p>
                @if (Route::has('admin.placements.create'))
                    <a href="{{ route('admin.placements.create') }}" class="btn btn-primary mt-3">{{ __('dashboard.admin.create') }}</a>
                @endif
            </div>
        @else
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card">
                    <dt>{{ __('dashboard.admin.companies') }}</dt>
                    <dd class="text-3xl font-bold text-brand-navy">{{ $companies }}</dd>
                </div>
                <div class="card">
                    <dt>{{ __('dashboard.admin.students') }}</dt>
                    <dd class="text-3xl font-bold text-brand-navy">{{ $total }}</dd>
                </div>
                @foreach ($modalities as $key => $modality)
                    <div class="card" wire:key="mod-{{ $key }}">
                        <dt>{{ __('dashboard.admin.in_modality', ['modality' => $modality['label']]) }}</dt>
                        <dd class="text-3xl font-bold text-brand-navy">{{ $modality['total'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>

    @if ($breakdown !== [])
        <section aria-labelledby="admin-breakdown-title">
            <h2 id="admin-breakdown-title" class="text-xl mb-3">{{ __('dashboard.admin.breakdown_title') }}</h2>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="admin-breakdown-title">
                <table class="w-full text-left border-collapse">
                    <caption class="sr-only">{{ __('dashboard.admin.breakdown_title') }}</caption>
                    <thead>
                        <tr class="border-b-2 border-brand-navy">
                            <th scope="col" class="py-2 px-3">{{ __('dashboard.admin.year') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('dashboard.admin.cycle') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ $modalities['orokorra']['label'] }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ $modalities['intentsiboa']['label'] }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('dashboard.admin.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($breakdown as $row)
                            <tr class="border-b border-line" wire:key="bd-{{ $row['year'] }}-{{ $row['cycle'] }}">
                                <td class="py-2 px-3">{{ $row['year'] }}</td>
                                <th scope="row" class="py-2 px-3" lang="eu">{{ $row['cycle'] }}</th>
                                <td class="py-2 px-3 text-right">{{ $row['orokorra'] }}</td>
                                <td class="py-2 px-3 text-right">{{ $row['intentsiboa'] }}</td>
                                <td class="py-2 px-3 text-right font-bold">{{ $row['total'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="grid gap-6 md:grid-cols-2">
        <section aria-labelledby="admin-incomplete-title">
            <h2 id="admin-incomplete-title" class="text-xl mb-3">{{ __('dashboard.admin.incomplete_title') }}</h2>
            @if ($incomplete === 0)
                <p class="card" role="status">{{ __('dashboard.admin.incomplete_empty') }}</p>
            @else
                <div class="card">
                    <p class="text-3xl font-bold text-brand-navy">{{ $incomplete }}</p>
                    <p class="mb-3">{{ trans_choice('dashboard.admin.incomplete_body', $withoutTutor, ['count' => $withoutTutor]) }}</p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary">{{ __('dashboard.admin.see_incomplete') }}</a>
                        @if ($withoutTutor > 0 && Route::has('admin.tutors.assign'))
                            <a href="{{ route('admin.tutors.assign') }}" class="btn btn-primary">{{ __('dashboard.admin.assign_tutors') }}</a>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        <section aria-labelledby="admin-overdue-title">
            <h2 id="admin-overdue-title" class="text-xl mb-3">{{ __('dashboard.admin.overdue_title', ['days' => $overdueDays]) }}</h2>
            @if ($overdue->isEmpty())
                <p class="card" role="status">{{ __('dashboard.admin.overdue_empty') }}</p>
            @else
                <ul class="flex flex-col gap-1 mb-3">
                    @foreach ($overdue as $row)
                        <li class="flex justify-between gap-3 border-b border-line pb-1" wire:key="od-{{ $loop->index }}">
                            <span>{{ $row['tutor'] ?? __('placements.missing.tutor') }}</span>
                            <span class="font-bold">{{ trans_choice('dashboard.admin.tasks_count', $row['count'], ['count' => $row['count']]) }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('admin.tasks.index') }}" class="inline-flex items-center gap-1">{{ __('dashboard.admin.see_overdue') }}<x-icon name="arrow-right" class="size-4" /></a>
            @endif
        </section>
    </div>

    <section aria-labelledby="admin-incidents-title">
        <h2 id="admin-incidents-title" class="text-xl mb-1">{{ __('dashboard.admin.incidents_title') }} <span class="text-muted font-normal">({{ $incidents->count() }})</span></h2>
        <p class="field-hint mb-3">{{ __('dashboard.admin.incidents_hint') }}</p>
        @if ($incidents->isEmpty())
            <p class="card" role="status">{{ __('dashboard.admin.incidents_empty') }}</p>
        @else
            <ul class="flex flex-col gap-2">
                @foreach ($incidents as $incident)
                    <li class="card flex flex-col gap-1 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4" wire:key="inc-{{ $incident->id }}">
                        <x-status-chip variant="warn" icon="exclamation" :label="\App\Domain\Tasks\Support\TaskLabel::for(\App\Domain\Tasks\Enums\TaskType::FollowUp, $incident->sequence)" />
                        <a href="{{ route('placements.show', $incident->placement_id) }}" class="font-bold">{{ $incident->placement->student->full_name }}</a>
                        <span class="text-muted">{{ $incident->placement->cycle->code ?? '' }} · {{ __('dashboard.admin.tutor', ['name' => $incident->placement->tutor->name ?? '—']) }}</span>
                        @if ($incident->held_on)
                            <span>{{ format_date($incident->held_on) }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
