{{-- LOCAL ONLY: preview of the E7/E8 widgets until E5's placement file exists. --}}
<x-layouts.app :title="__('invitations.dev.title')">
    <h1 class="text-2xl mb-6">{{ __('invitations.dev.title') }}</h1>

    <p class="mb-6"><span class="font-bold">{{ __('tasks.next.column') }}:</span> @include('tasks.partials.next-task', ['next' => $next])</p>

    <div class="grid gap-6 lg:grid-cols-2">
        <livewire:student-access.button :placement="$placement" />
        <livewire:documents.panel :placement="$placement" />
    </div>
</x-layouts.app>
