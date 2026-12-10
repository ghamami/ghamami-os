<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-gray-100 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
    <button type="button" class="rounded-xl p-2 text-gray-500 hover:bg-gray-100 lg:hidden" x-on:click="sidebarOpen = true" aria-label="{{ __('ui.header.open_menu') }}">
        <x-icon name="menu" class="h-6 w-6" />
    </button>

    {{-- جستجوی سراسری --}}
    <button
        type="button"
        class="flex min-w-0 flex-1 items-center gap-2.5 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-sm text-gray-400 transition hover:border-gray-300 hover:bg-white sm:max-w-sm sm:flex-none sm:basis-80"
        x-on:click="window.dispatchEvent(new CustomEvent('open-palette'))"
    >
        <x-icon name="search" class="h-4 w-4 shrink-0" />
        <span class="truncate">{{ __('ui.header.search') }}</span>
        <kbd class="ms-auto hidden shrink-0 rounded-md border border-gray-200 bg-white px-1.5 py-0.5 font-sans text-[11px] text-gray-400 sm:inline" dir="ltr">Ctrl K</kbd>
    </button>

    <div class="ms-auto flex items-center gap-3">
        <span class="hidden text-sm text-gray-500 md:block">{{ jdate_fa(now(), 'l j F Y') }}</span>

        <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
            <button type="button" class="flex items-center gap-2 rounded-xl px-2 py-1.5 transition hover:bg-gray-100" x-on:click="open = !open" :aria-expanded="open">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ mb_substr($user->name, 0, 1) }}</span>
                <span class="hidden text-sm font-medium text-gray-700 sm:block">{{ $user->name }}</span>
                <x-icon name="chevron-down" class="h-4 w-4 text-gray-400" />
            </button>

            <div
                x-show="open" x-cloak
                x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="absolute end-0 mt-2 w-52 origin-top-left rounded-2xl border border-gray-100 bg-white p-1.5 shadow-float"
            >
                <div class="px-3 py-2">
                    <p class="text-sm font-medium text-gray-800">{{ $user->name }}</p>
                    <p class="text-xs text-gray-500">{{ __('ui.roles.'.$user->role) }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-red-600 transition hover:bg-red-50">
                        <x-icon name="logout" class="h-4 w-4" />
                        {{ __('ui.header.logout') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
