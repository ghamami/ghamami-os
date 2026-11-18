{{-- پس‌زمینه‌ی موبایل --}}
<div
    x-show="sidebarOpen" x-cloak
    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-30 bg-gray-900/40 lg:hidden"
    x-on:click="sidebarOpen = false"
></div>

{{-- سایدبار راست؛ در RTL «start» همان راست است --}}
<aside
    class="fixed inset-y-0 start-0 z-40 flex w-64 flex-col border-e border-gray-100 bg-white transition-transform duration-200 ease-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
    aria-label="{{ __('ui.app_name') }}"
>
    <div class="flex h-16 shrink-0 items-center justify-between gap-3 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white shadow-soft">
                <x-icon name="phone" class="h-5 w-5" />
            </span>
            <span class="text-lg font-bold text-gray-900">{{ __('ui.app_name') }}</span>
        </a>
        <button type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 lg:hidden" x-on:click="sidebarOpen = false" aria-label="{{ __('ui.header.close_menu') }}">
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <nav class="min-h-0 flex-1 space-y-6 overflow-y-auto px-3 py-4">
        @foreach ($navGroups as $group)
            <div>
                @if ($group['title'])
                    <p class="mb-2 px-3 text-xs font-medium text-gray-400">{{ $group['title'] }}</p>
                @endif
                <ul class="space-y-1">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a
                                href="{{ $item['url'] }}"
                                @class([
                                    'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                    'bg-indigo-50 text-indigo-700' => $item['active'],
                                    'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => ! $item['active'],
                                ])
                                @if ($item['active']) aria-current="page" @endif
                            >
                                <x-icon
                                    :name="$item['icon']"
                                    :class="'h-5 w-5 shrink-0 transition '.($item['active'] ? 'text-indigo-600' : 'text-gray-400 group-hover:text-gray-600')"
                                />
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-gray-100 p-3">
        <div class="flex items-center gap-3 rounded-xl px-3 py-2">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ mb_substr($user->name, 0, 1) }}</span>
            <div class="min-w-0 leading-tight">
                <p class="truncate text-sm font-medium text-gray-800">{{ $user->name }}</p>
                <p class="text-xs text-gray-500">{{ __('ui.roles.'.$user->role) }}</p>
            </div>
        </div>
    </div>
</aside>
