@php $layout = auth()->check() ? 'layouts.app' : 'layouts.guest'; @endphp
<x-dynamic-component :component="$layout" :title="__('legal.title')">
    <article class="max-w-3xl">
        <h1 class="text-2xl mb-4">{{ __('legal.title') }}</h1>
        <div class="alert mb-6" role="note"><p>{{ __('legal.pending_dpo') }}</p></div>
        <h2 class="text-lg mt-6 mb-2">{{ __('legal.controller_title') }}</h2>
        <p>{{ __('legal.controller_body') }}</p>
        <h2 class="text-lg mt-6 mb-2">{{ __('legal.purpose_title') }}</h2>
        <p>{{ __('legal.purpose_body') }}</p>
        <h2 class="text-lg mt-6 mb-2">{{ __('legal.retention_title') }}</h2>
        <p>{{ __('legal.retention_body', ['years' => config('dual.retention_years')]) }}</p>
        <h2 class="text-lg mt-6 mb-2">{{ __('legal.rights_title') }}</h2>
        <p>{{ __('legal.rights_body') }}</p>
    </article>
</x-dynamic-component>
