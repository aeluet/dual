<div class="flex flex-col gap-8">
    @forelse ($placements as $placement)
        @php $instructor = $placement->currentInstructorAssignment?->instructor; @endphp
        <div class="flex flex-col gap-6" wire:key="st-home-{{ $placement->id }}">
            <section aria-labelledby="st-data-{{ $placement->id }}">
                <h2 id="st-data-{{ $placement->id }}" class="text-xl mb-3">{{ __('dashboard.student.data_title', ['year' => $placement->academicYear->code]) }}</h2>
                <div class="card">
                    <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                        <dt class="font-bold">{{ __('dashboard.student.name') }}</dt>
                        <dd>{{ $placement->student->full_name }}</dd>
                        <dt class="font-bold">{{ __('dashboard.student.cycle') }}</dt>
                        <dd><span lang="eu">{{ $placement->cycle->name_eu ?? $placement->cycle->code }}</span></dd>
                        <dt class="font-bold">{{ __('dashboard.student.company') }}</dt>
                        <dd>{{ $placement->company->name ?? '—' }}</dd>
                        <dt class="font-bold">{{ __('dashboard.student.dates') }}</dt>
                        <dd>{{ $placement->starts_on ? format_date($placement->starts_on) : '—' }} – {{ $placement->ends_on ? format_date($placement->ends_on) : '—' }}</dd>
                        <dt class="font-bold">{{ __('dashboard.student.modality') }}</dt>
                        <dd>{{ $placement->modality->label() }}</dd>
                        <dt class="font-bold">{{ __('dashboard.student.status') }}</dt>
                        <dd><x-status-chip :status="$placement->status" /></dd>
                    </dl>
                    <div class="flex flex-wrap gap-x-6 gap-y-2 mt-4">
                        <a href="{{ route('placements.show', $placement) }}" class="inline-flex items-center gap-1">{{ __('dashboard.student.open_file') }}<x-icon name="arrow-right" class="size-4" /></a>
                        @if (config('dual.features.planning'))
                            {{-- E11 · RF-PLA-07: the plan, read only, in the Plan tab of the file. --}}
                            <a href="{{ route('placements.show', ['placement' => $placement, 'tab' => 'plan']) }}" class="inline-flex items-center gap-1" data-plan-link>{{ __('plan.student_home.link') }}<x-icon name="arrow-right" class="size-4" /></a>
                        @endif
                    </div>
                </div>
            </section>

            <div class="grid gap-6 md:grid-cols-2">
                <section aria-labelledby="st-instructor-{{ $placement->id }}">
                    <h2 id="st-instructor-{{ $placement->id }}" class="text-xl mb-3">{{ __('dashboard.student.instructor_title') }}</h2>
                    <div class="card">
                        @if ($instructor)
                            <p class="font-bold">{{ $instructor->full_name }}</p>
                            @if ($instructor->position)<p>{{ $instructor->position }}</p>@endif
                            @if ($instructor->email)<p class="break-all"><a href="mailto:{{ $instructor->email }}">{{ $instructor->email }}</a></p>@endif
                            @if ($instructor->phone)<p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $instructor->phone) }}">{{ $instructor->phone }}</a></p>@endif
                        @else
                            <p role="status">{{ __('dashboard.student.instructor_empty') }}</p>
                        @endif
                    </div>
                </section>

                <section aria-labelledby="st-tutor-{{ $placement->id }}">
                    <h2 id="st-tutor-{{ $placement->id }}" class="text-xl mb-3">{{ __('dashboard.student.tutor_title') }}</h2>
                    <div class="card">
                        @if ($placement->tutor)
                            <p class="font-bold">{{ $placement->tutor->name }}</p>
                            <p class="break-all"><a href="mailto:{{ $placement->tutor->email }}">{{ $placement->tutor->email }}</a></p>
                        @else
                            <p role="status">{{ __('dashboard.student.tutor_empty') }}</p>
                        @endif
                    </div>
                </section>
            </div>

            <livewire:reflections.current-month :placement="$placement" :key="'st-reflection-'.$placement->id" />{{-- RF-DSH-02 (E12) --}}

            <livewire:documents.panel :placement="$placement" :key="'st-docs-'.$placement->id" />
        </div>
    @empty
        <div class="card" role="status">
            <p class="font-bold mb-1">{{ __('dashboard.student.empty_title') }}</p>
            <p>{{ __('dashboard.student.empty_body') }}</p>
        </div>
    @endforelse
</div>
