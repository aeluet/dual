<div>
    <nav aria-label="{{ __('placement_file.breadcrumb') }}" class="mb-2">
        @can('viewAny', \App\Domain\Placements\Models\Placement::class)
            <a href="{{ route('placements.index') }}" class="inline-flex items-center gap-1"><x-icon name="arrow-left" class="size-4" />{{ __('students.list.title') }}</a>
        @endcan
    </nav>

    <header class="flex flex-wrap items-center gap-3 mb-6">
        <div class="me-auto">
            <p class="eyebrow">{{ $placement->cycle->code }} · {{ $placement->academicYear->code }} · {{ $placement->modality->label() }}</p>
            <h1 class="text-2xl">{{ $placement->student->full_name }}</h1>
        </div>
        <livewire:placements.status-badge :placement="$placement" />
    </header>

    @if (config('dual.features.evaluation'))
        @can('generateReport', $placement)
            <livewire:reports.generate :placement="$placement" />{{-- E14 (RF-INF-01), admin and own tutor --}}
        @endcan
    @endif

    <x-tabs id="placement" :tabs="$tabs" :active="$activeTab" :label="__('placements.tabs.label')">
        <x-tabs.panel tabs="placement" name="data" :active="$activeTab === 'data'">
            <livewire:placements.details :placement="$placement" />

            <livewire:student-access.button :placement="$placement" />

            <livewire:placements.tutor-panel :placement="$placement" />
            <livewire:placements.instructor-panel :placement="$placement" />

            @can('export', $placement->student)
                <x-retention.student-export :student="$placement->student" />{{-- E15 · SEC-28, admin --}}
            @endcan
        </x-tabs.panel>

        @isset($tabs['plan'])
            <x-tabs.panel tabs="placement" name="plan" :active="$activeTab === 'plan'">
                <livewire:planning.plan-tab :placement="$placement" />
            </x-tabs.panel>
        @endisset

        @isset($tabs['follow_ups'])
            <x-tabs.panel tabs="placement" name="follow_ups" :active="$activeTab === 'follow_ups'">
                <livewire:follow-ups.panel :placement="$placement" />
            </x-tabs.panel>
        @endisset

        @isset($tabs['reflections'])
            <x-tabs.panel tabs="placement" name="reflections" :active="$activeTab === 'reflections'">
                <livewire:reflections.panel :placement="$placement" />
            </x-tabs.panel>
        @endisset

        @isset($tabs['evaluation'])
            <x-tabs.panel tabs="placement" name="evaluation" :active="$activeTab === 'evaluation'">
                <livewire:evaluation.form :placement="$placement" />
            </x-tabs.panel>
        @endisset

        <x-tabs.panel tabs="placement" name="documents" :active="$activeTab === 'documents'">
            <livewire:documents.panel :placement="$placement" />
        </x-tabs.panel>

        @isset($tabs['history'])
            <x-tabs.panel tabs="placement" name="history" :active="$activeTab === 'history'">
                <livewire:placements.history :placement="$placement" />
            </x-tabs.panel>
        @endisset
    </x-tabs>
</div>
