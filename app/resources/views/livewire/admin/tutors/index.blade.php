<div>
    <div class="flex flex-wrap items-center gap-3 mb-6">
        <h1 class="text-2xl me-auto">{{ __('tutors.index.title') }}</h1>
        <a href="{{ route('admin.tutors.assign') }}" class="btn btn-primary"><x-icon name="users" />{{ __('tutors.assign.title') }}</a>
    </div>
    <p class="mb-4 text-muted">{{ __('tutors.index.intro') }}</p>
    @include('livewire.shared.data-table')
</div>
