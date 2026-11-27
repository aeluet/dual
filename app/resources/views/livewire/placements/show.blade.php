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

    <x-tabs id="placement" :tabs="$tabs" active="data" :label="__('placements.tabs.label')">
        <x-tabs.panel tabs="placement" name="data" :active="true">
            <livewire:placements.details :placement="$placement" />

            {{-- slot:student-access --}}
            <div data-slot="student-access"></div>

            <livewire:placements.tutor-panel :placement="$placement" />
            <livewire:placements.instructor-panel :placement="$placement" />
        </x-tabs.panel>

        @isset($tabs['plan'])
            <x-tabs.panel tabs="placement" name="plan">
                <div class="card" role="status"><p>{{ __('placement_file.empty.plan') }}</p></div>
            </x-tabs.panel>
        @endisset

        @isset($tabs['follow_ups'])
            <x-tabs.panel tabs="placement" name="follow_ups">
                {{-- E9 builds the follow-ups here. --}}
                <div class="card" role="status"><p>{{ __('placement_file.empty.follow_ups') }}</p></div>
            </x-tabs.panel>
        @endisset

        @isset($tabs['reflections'])
            <x-tabs.panel tabs="placement" name="reflections">
                <div class="card" role="status"><p>{{ __('placement_file.empty.reflections') }}</p></div>
            </x-tabs.panel>
        @endisset

        @isset($tabs['evaluation'])
            <x-tabs.panel tabs="placement" name="evaluation">
                <div class="card" role="status"><p>{{ __('placement_file.empty.evaluation') }}</p></div>
            </x-tabs.panel>
        @endisset

        <x-tabs.panel tabs="placement" name="documents">
            {{-- slot:documents --}}
            <div data-slot="documents"></div>
        </x-tabs.panel>

        @isset($tabs['history'])
            <x-tabs.panel tabs="placement" name="history">
                <livewire:placements.history :placement="$placement" />
            </x-tabs.panel>
        @endisset
    </x-tabs>
</div>
