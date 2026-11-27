{{-- Start page by role (E10, RF-DSH-01..03, UX-01). A user with several roles sees each block. --}}
<x-layouts.app :title="__('dashboard.title')">
    <p class="eyebrow mb-1">{{ __('home.eyebrow') }}</p>
    <h1 class="text-3xl mb-6">{{ __('home.greeting', ['name' => $user->name]) }}</h1>

    <div class="flex flex-col gap-12">
        @foreach ($roles as $role)
            <div data-dashboard="{{ $role->value }}">
                @if (count($roles) > 1)
                    <p class="eyebrow mb-3">{{ __('dashboard.as_role', ['role' => $role->label()]) }}</p>
                @endif
                @switch($role->value)
                    @case('admin')
                        <livewire:dashboard.admin-home />
                        @break
                    @case('tutor')
                        <livewire:dashboard.tutor-home />
                        @break
                    @case('student')
                        <livewire:dashboard.student-home />
                        @break
                @endswitch
            </div>
        @endforeach
    </div>
</x-layouts.app>
