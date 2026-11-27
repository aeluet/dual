@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-white">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 btn btn-primary">{{ __('ui.skip_to_content') }}</a>

    <header class="bg-brand-navy">
        <div class="mx-auto max-w-5xl px-4 py-6 flex flex-wrap items-center justify-between gap-4">
            <x-logo :inverse="true" />
            <x-locale-switcher class="[&_button]:text-white [&_button]:decoration-brand-cyan [&_button:focus-visible]:outline-white" />
        </div>
    </header>

    <main id="main" tabindex="-1" class="flex-1 w-full mx-auto max-w-md px-4 py-10">
        <x-flash />
        {{ $slot }}
    </main>

    <x-layouts.footer />

    <div id="app-announcer" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
    @livewireScriptConfig
</body>
</html>
