@props(['title' => null])
@php
    $user = auth()->user();
    $navItems = app(\App\Support\Navigation\NavigationRegistry::class)->for($user);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="session-lifetime" content="{{ config('session.lifetime') }}">
    <meta name="session-warning" content="{{ config('dual.session_warning_minutes') }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-white">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 btn btn-primary">{{ __('ui.skip_to_content') }}</a>

    {{-- C-5: white top bar with logo and role menu; no side menu, no decorative bands. --}}
    <header class="sticky top-0 z-40 bg-white border-b border-line">
        <div class="mx-auto max-w-7xl px-4 flex items-center gap-4 min-h-16">
            <a href="{{ route('home') }}" class="no-underline shrink-0" aria-label="{{ __('nav.home_logo') }}">
                <x-logo />
            </a>

            <nav aria-label="{{ __('nav.main') }}" class="hidden md:block flex-1">
                <ul class="flex flex-wrap gap-1">
                    @foreach ($navItems as $item)
                        <li>
                            <a href="{{ $item->url }}" @if ($item->active) aria-current="page" @endif
                               @class(['inline-flex items-center gap-2 px-3 min-h-11 rounded no-underline font-bold',
                                       'text-brand-navy bg-light' => $item->active, 'text-ink hover:bg-light' => ! $item->active])>
                                <x-icon :name="$item->icon" />{{ $item->label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="ms-auto hidden md:flex items-center gap-3">
                <x-locale-switcher />
                @if ($user)
                    <span class="text-sm text-muted">{{ $user->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary"><x-icon name="logout" />{{ __('auth.logout') }}</button>
                    </form>
                @endif
            </div>

            <button type="button" class="md:hidden ms-auto btn btn-secondary" data-menu-toggle aria-controls="mobile-menu" aria-expanded="false">
                <x-icon name="menu" /><span>{{ __('nav.menu') }}</span>
            </button>
        </div>

        <div id="mobile-menu" class="md:hidden border-t border-line bg-white" hidden>
            <nav aria-label="{{ __('nav.main') }}" class="px-4 py-3">
                <ul class="flex flex-col gap-1">
                    @foreach ($navItems as $item)
                        <li>
                            <a href="{{ $item->url }}" @if ($item->active) aria-current="page" @endif
                               @class(['flex items-center gap-2 px-3 min-h-11 rounded no-underline font-bold',
                                       'text-brand-navy bg-light' => $item->active, 'text-ink' => ! $item->active])>
                                <x-icon :name="$item->icon" />{{ $item->label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <div class="px-4 pb-4 flex flex-col gap-3">
                <x-locale-switcher />
                @if ($user)
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary w-full"><x-icon name="logout" />{{ __('auth.logout') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </header>

    <main id="main" tabindex="-1" class="flex-1 mx-auto max-w-7xl w-full px-4 py-6">
        <x-flash />
        {{ $slot }}
    </main>

    <x-layouts.footer />

    {{-- UX-09: global live region for status messages. --}}
    <div id="app-announcer" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>

    @auth
        <x-session-timeout />
    @endauth

    @livewireScriptConfig
</body>
</html>
