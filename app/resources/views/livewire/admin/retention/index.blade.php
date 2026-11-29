<div data-retention @if ($polling) wire:poll.10s @endif>
    <h1 class="text-2xl mb-2">{{ __('retention.title') }}</h1>
    <p class="field-hint mb-6">{{ __('retention.intro') }}</p>

    {{-- Purge status (ADR-0023): blocked until the DPO minutes. --}}
    <section class="card mb-8 min-w-0" aria-labelledby="purge-status-title">
        <h2 id="purge-status-title" class="text-lg mb-2">{{ __('retention.status.title') }}</h2>
        <p class="mb-2">
            @if ($purgeEnabled)
                <x-status-chip variant="warn" icon="exclamation" :label="__('retention.status.enabled')" />
            @else
                <x-status-chip variant="navy" icon="shield" :label="__('retention.status.disabled')" />
            @endif
        </p>
        <p class="mb-2">{{ $purgeEnabled ? __('retention.status.enabled_help') : __('retention.status.disabled_help') }}</p>
        <ul class="list-disc ps-5 mb-3">
            <li>{{ __('retention.status.rule_years', ['years' => $retentionYears]) }} {{ __('retention.anchors.'.$anchor) }}</li>
            <li>{{ __('retention.status.rule_notice', ['days' => $noticeDays]) }}</li>
            <li>{{ __('retention.status.rule_companies') }}</li>
        </ul>

        <h3 class="text-base mb-1">{{ __('retention.runs.title') }}</h3>
        @if ($runs->isEmpty())
            <p role="status">{{ __('retention.runs.empty') }}</p>
        @else
            <ul class="flex flex-col gap-1">
                @foreach ($runs as $run)
                    <li wire:key="run-{{ $run->id }}">
                        {{ format_datetime($run->started_at) }} · {{ $run->mode->label() }} · {{ $run->status->label() }} ·
                        {{ __('retention.runs.counts', ['candidates' => $run->candidates, 'purged' => $run->purged]) }}
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- RF-RET-03: what will be purged within notice_days. --}}
    <section class="mb-8 min-w-0" aria-labelledby="upcoming-title">
        <h2 id="upcoming-title" class="text-lg mb-1">{{ __('retention.upcoming.title', ['days' => $noticeDays]) }} <span class="text-muted font-normal">({{ $upcoming->count() }})</span></h2>
        <p class="field-hint mb-3">{{ __('retention.upcoming.intro') }}</p>
        @if ($upcoming->isEmpty())
            <div class="card" role="status"><p>{{ __('retention.upcoming.empty') }}</p></div>
        @else
            <ul class="flex flex-col gap-2 mb-4 sm:flex-row sm:flex-wrap">
                @foreach ($groups as $group)
                    <li wire:key="group-{{ $group['year_id'] }}-{{ $group['cycle_id'] }}">
                        <button type="button" class="btn btn-secondary" wire:click="requestArchiveFor({{ $group['year_id'] }}, {{ $group['cycle_id'] }})" wire:loading.attr="disabled">
                            <x-icon name="document" />{{ __('retention.upcoming.prepare_zip', ['cycle' => $group['cycle'], 'year' => $group['year'], 'count' => $group['count']]) }}
                        </button>
                    </li>
                @endforeach
            </ul>
            <div class="overflow-x-auto max-w-full" role="region" tabindex="0" aria-labelledby="upcoming-title">
                <table class="w-full text-left border-collapse">
                    <caption class="sr-only">{{ __('retention.upcoming.caption') }}</caption>
                    <thead>
                        <tr class="border-b-2 border-brand-navy">
                            <th scope="col" class="py-2 px-3">{{ __('retention.upcoming.student') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('retention.upcoming.cycle_year') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('retention.upcoming.purge_after') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('retention.upcoming.notice') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($upcoming as $placement)
                            <tr class="border-b border-line" wire:key="up-{{ $placement->id }}">
                                <th scope="row" class="py-2 px-3 font-bold">
                                    <a href="{{ route('placements.show', $placement) }}">{{ $placement->student->full_name }}</a>
                                </th>
                                <td class="py-2 px-3"><span lang="eu">{{ $placement->cycle->code }}</span> · {{ $placement->academicYear->code }}</td>
                                <td class="py-2 px-3">
                                    {{ format_date($placement->purge_after) }}
                                    @if ($placement->purge_after !== null && $placement->purge_after->lte($today))
                                        <x-status-chip variant="bad" icon="clock" :label="__('retention.upcoming.expired')" />
                                    @endif
                                </td>
                                <td class="py-2 px-3">
                                    @if ($placement->purge_notified_at !== null)
                                        <x-status-chip variant="good" icon="check-circle" :label="__('retention.upcoming.notified', ['date' => format_date($placement->purge_notified_at)])" />
                                    @else
                                        <x-status-chip variant="muted" icon="minus-circle" :label="__('retention.upcoming.not_notified')" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- RF-INF-03: ZIP of the reports of a cycle and academic year. --}}
    <section class="card mb-8 min-w-0" aria-labelledby="archives-title">
        <h2 id="archives-title" class="text-lg mb-1">{{ __('retention.archives.title') }}</h2>
        <p class="field-hint mb-3">{{ __('retention.archives.intro') }}</p>

        <form wire:submit="requestArchive" class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end mb-4" novalidate>
            @php $yearError = $errors->first('academicYearId'); $cycleError = $errors->first('cycleId'); @endphp
            <div class="min-w-0">
                <label for="archive-year" class="field-label">{{ __('retention.archives.year') }}</label>
                <select id="archive-year" class="field-input" wire:model="academicYearId" required aria-required="true"
                        @if ($yearError) aria-invalid="true" aria-describedby="archive-year-error" @endif>
                    <option value="">{{ __('retention.archives.choose') }}</option>
                    @foreach ($years as $year)
                        <option value="{{ $year->id }}">{{ $year->code }}</option>
                    @endforeach
                </select>
                @if ($yearError)
                    <p id="archive-year-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $yearError }}</span></p>
                @endif
            </div>
            <div class="min-w-0">
                <label for="archive-cycle" class="field-label">{{ __('retention.archives.cycle') }}</label>
                <select id="archive-cycle" class="field-input" wire:model="cycleId" required aria-required="true"
                        @if ($cycleError) aria-invalid="true" aria-describedby="archive-cycle-error" @endif>
                    <option value="">{{ __('retention.archives.choose') }}</option>
                    @foreach ($cycles as $cycle)
                        <option value="{{ $cycle->id }}" lang="eu">{{ $cycle->code }} · {{ $cycle->name_eu }}</option>
                    @endforeach
                </select>
                @if ($cycleError)
                    <p id="archive-cycle-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $cycleError }}</span></p>
                @endif
            </div>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled"><x-icon name="document" />{{ __('retention.archives.button') }}</button>
        </form>

        <h3 class="text-base mb-2">{{ __('retention.archives.list_title') }}</h3>
        @if ($archives->isEmpty())
            <p role="status">{{ __('retention.archives.list_empty') }}</p>
        @else
            <ul class="flex flex-col gap-3" data-archives>
                @foreach ($archives as $archive)
                    <li class="border-b border-line pb-2 flex flex-col gap-1 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3" wire:key="archive-{{ $archive->id }}">
                        <span class="font-bold"><span lang="eu">{{ $archive->cycle->code }}</span> · {{ $archive->academicYear->code }}</span>
                        <x-status-chip :status="$archive->status" />
                        <span class="text-muted">{{ __('retention.archives.meta', ['count' => $archive->placements_count, 'date' => format_datetime($archive->created_at)]) }}</span>
                        @if ($archive->isDownloadable())
                            <span class="text-muted">{{ __('retention.archives.expires', ['date' => format_datetime($archive->expires_at)]) }}</span>
                            <a class="btn btn-secondary" href="{{ route('admin.retention.archives.download', $archive->id) }}">
                                <x-icon name="document" />{{ __('retention.archives.download') }}
                                <span class="sr-only">{{ $archive->cycle->code }} {{ $archive->academicYear->code }}</span>
                            </a>
                        @elseif ($archive->status === \App\Domain\Retention\Enums\ReportArchiveStatus::Ready)
                            <span class="text-muted">{{ __('retention.archives.expired') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
