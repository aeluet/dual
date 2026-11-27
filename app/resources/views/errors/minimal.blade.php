{{--
    Replaces Laravel's errors::minimal (used by 401/402/403/404/419/429/500/503): the framework one
    has an inline <style>, blocked by our CSP (ADR-0004), and English-only texts.
    Same layout as login, translated (lang/{eu,es}/errors.php), with a way back (UX-10).
--}}
@php
    $code = trim((string) $__env->yieldContent('code'));
    $key = \Illuminate\Support\Facades\Lang::has('errors.'.$code.'.title') ? $code : 'default';
@endphp
<x-layouts.guest :title="__('errors.'.$key.'.title')">
    <p class="eyebrow mb-1">{{ __('errors.code', ['code' => $code]) }}</p>
    <h1 class="text-2xl mb-3">{{ __('errors.'.$key.'.title') }}</h1>
    <p class="mb-6">{{ __('errors.'.$key.'.body') }}</p>
    <a href="{{ url('/') }}" class="btn btn-primary">{{ __('errors.back_home') }}</a>
</x-layouts.guest>
