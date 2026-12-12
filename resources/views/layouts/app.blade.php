<!DOCTYPE html>
<html lang="fa" dir="rtl" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('ui.app_name')) · {{ __('ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-full" x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false">
    @php
        $user = auth()->user();
        $navGroups = app(\App\Services\MenuLayoutResolver::class)->resolve($user);
        $palette = \App\Support\Navigation::paletteFor($user);
    @endphp

    @include('partials.sidebar')

    <div class="lg:ps-64">
        @include('partials.header')

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            @hasSection('heading')
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-bold text-gray-900">@yield('heading')</h1>
                        @hasSection('subheading')
                            <p class="mt-1 text-sm text-gray-500">@yield('subheading')</p>
                        @endif
                    </div>
                    @yield('actions')
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @include('partials.command-palette')
    <x-toast />
    @stack('modals')
    @stack('scripts')
</body>
</html>
