{{-- Placeholder start page. E10 replaces it with the role dashboards (RF-DSH-01..03). --}}
<x-layouts.app :title="__('home.title')">
    <p class="eyebrow mb-1">{{ __('home.eyebrow') }}</p>
    <h1 class="text-3xl mb-6">{{ __('home.greeting', ['name' => $user->name]) }}</h1>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($roles as $role)
            <section class="card" aria-labelledby="role-{{ $role->value }}">
                <h2 id="role-{{ $role->value }}" class="text-lg mb-2">{{ $role->label() }}</h2>
                <p>{{ __('home.empty.'.$role->value) }}</p>
            </section>
        @endforeach
    </div>
</x-layouts.app>
